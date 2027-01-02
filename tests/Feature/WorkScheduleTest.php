<?php

namespace Tests\Feature;

use App\DTOs\GeoPoint;
use App\Enums\AttendanceStatus;
use App\Exceptions\AttendanceException;
use App\Models\AttendanceEvent;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\OfficialHoliday;
use App\Models\User;
use App\Models\WorkLocation;
use App\Models\WorkSchedule;
use App\Services\Attendance\AttendanceService;
use App\Services\Schedule\WorkScheduleResolver;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class WorkScheduleTest extends TestCase
{
    use RefreshDatabase;

    private Employee $employee;

    private WorkLocation $location;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(VerifyCsrfToken::class);

        Carbon::setTestNow(Carbon::parse('2026-03-02 08:00:00'));

        $this->location = WorkLocation::query()->create([
            'code' => 'HQ',
            'name_ar' => 'المقر الرئيسي',
            'latitude' => 32.8872,
            'longitude' => 13.1913,
            'geofence_radius_m' => 100,
            'is_active' => true,
        ]);

        $this->employee = Employee::query()->create([
            'user_id' => User::factory()->create()->id,
            'employee_number' => 'EMP-0001',
            'full_name_ar' => 'أحمد الاختبار',
            'hire_date' => '2025-01-01',
            'work_location_id' => $this->location->id,
            'daily_hours' => 8,
            'start_time' => '08:00',
            'end_time' => '16:00',
            'grace_minutes' => 15,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_resolver_uses_per_day_rules_for_alternating_shifts(): void
    {
        $schedule = $this->schedule([
            'days' => [
                0 => ['08:00', '16:00'],
                1 => ['16:00', '00:00'],
                2 => ['08:00', '16:00'],
            ],
        ]);

        $this->employee->update(['work_schedule_id' => $schedule->id]);

        $resolver = app(WorkScheduleResolver::class);

        $monday = $resolver->for($this->employee, Carbon::parse('2026-03-02'));
        $tuesday = $resolver->for($this->employee, Carbon::parse('2026-03-03'));

        $this->assertSame('16:00', $monday->start->format('H:i'));
        $this->assertSame('00:00', $monday->end->format('H:i'));
        $this->assertTrue($monday->end->isNextDay());

        $this->assertSame('08:00', $tuesday->start->format('H:i'));
        $this->assertSame('16:00', $tuesday->end->format('H:i'));
    }

    public function test_weekly_summary_handles_non_contiguous_working_days(): void
    {
        $schedule = $this->schedule([
            'days' => [
                0 => ['08:00', '16:00'],
                1 => ['08:00', '16:00'],
                2 => ['08:00', '16:00'],
                3 => ['08:00', '16:00'],
                4 => ['08:00', '16:00'],
                6 => ['08:00', '16:00'],
            ],
        ]);

        $summary = $schedule->load('days')->weeklySummary();

        $this->assertStringContainsString('6', $summary);
        $this->assertStringContainsString(__('أيام'), $summary);

        $single = $this->schedule(['days' => [5 => ['09:00', '17:00']]]);

        $this->assertStringContainsString(__('الجمعة'), $single->load('days')->weeklySummary());

        $none = WorkSchedule::query()->create([
            'name' => 'بدون أيام',
            'type' => 'fixed',
            'daily_hours' => 8,
            'start_time' => '08:00',
            'end_time' => '16:00',
            'grace_minutes' => 0,
            'break_minutes' => 0,
            'is_active' => true,
        ]);

        $this->assertSame(__('بدون أيام عمل'), $none->weeklySummary());
    }

    public function test_resolver_marks_non_working_days(): void
    {
        $schedule = $this->schedule(['days' => [0 => ['08:00', '16:00']]]);
        $this->employee->update(['work_schedule_id' => $schedule->id]);

        $rule = app(WorkScheduleResolver::class)->for($this->employee, Carbon::parse('2026-03-06'));

        $this->assertFalse($rule->isWorkingDay);
    }

    public function test_check_in_is_rejected_before_punch_window_opens(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-03-02 06:00:00'));
        $this->employee->update(['work_schedule_id' => $this->schedule([
            'days' => [1 => ['08:00', '16:00']],
            'punch_in_from' => '07:00',
            'punch_in_to' => '09:30',
        ])->id]);

        try {
            app(AttendanceService::class)->checkIn($this->employee, $this->point());
            $this->fail('Check-in should have been rejected before the punch window.');
        } catch (AttendanceException $exception) {
            $this->assertSame('punch_too_early', $exception->reason);
        }
    }

    public function test_check_in_is_rejected_after_punch_window_closes(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-03-02 10:15:00'));
        $this->employee->update(['work_schedule_id' => $this->schedule([
            'days' => [1 => ['08:00', '16:00']],
            'punch_in_from' => '07:00',
            'punch_in_to' => '09:30',
        ])->id]);

        try {
            app(AttendanceService::class)->checkIn($this->employee, $this->point());
            $this->fail('Check-in should have been rejected after the punch window.');
        } catch (AttendanceException $exception) {
            $this->assertSame('punch_window_closed', $exception->reason);
        }
    }

    public function test_check_in_is_rejected_on_non_working_day(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-03-06 09:00:00'));
        $this->employee->update(['work_schedule_id' => $this->schedule([
            'days' => [1 => ['08:00', '16:00']],
        ])->id]);

        $this->expectException(AttendanceException::class);

        app(AttendanceService::class)->checkIn($this->employee, $this->point());
    }

    public function test_friday_and_saturday_can_be_working_days(): void
    {
        $schedule = $this->schedule([
            'days' => [
                5 => ['08:00', '16:00'],
                6 => ['08:00', '16:00'],
            ],
        ]);

        $this->assertSame([5, 6], $schedule->working_days);
        $this->assertTrue($schedule->isWorkingDay(5));
        $this->assertTrue($schedule->isWorkingDay(6));
        $this->assertFalse($schedule->isWorkingDay(0));
    }

    public function test_check_in_is_accepted_on_friday_when_it_is_a_working_day(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-03-06 08:00:00'));
        $this->employee->update(['work_schedule_id' => $this->schedule([
            'days' => [5 => ['08:00', '16:00']],
        ])->id]);

        $record = app(AttendanceService::class)->checkIn($this->employee, $this->point());

        $this->assertSame('2026-03-06', $record->work_date->toDateString());
        $this->assertSame(AttendanceStatus::Present, $record->status);
    }

    public function test_mark_absences_covers_saturday_when_it_is_a_working_day(): void
    {
        $this->employee->update(['work_schedule_id' => $this->schedule([
            'days' => [6 => ['08:00', '16:00']],
        ])->id]);

        $created = app(AttendanceService::class)->markAbsences(Carbon::parse('2026-03-07'));

        $this->assertSame(1, $created);
    }

    public function test_rejected_attempt_keeps_the_work_location(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-03-02 08:00:00'));
        $this->employee->update(['work_schedule_id' => $this->schedule([
            'days' => [1 => ['08:00', '16:00']],
        ])->id]);

        $farPoint = new GeoPoint(
            latitude: 32.9500,
            longitude: 13.3000,
            accuracy: 10.0,
            isMock: false,
            device: 'Android 14',
            ip: '127.0.0.1',
        );

        try {
            app(AttendanceService::class)->checkIn($this->employee, $farPoint);
        } catch (AttendanceException) {
            // expected: outside the geofence
        }

        $event = AttendanceEvent::query()->latest('id')->firstOrFail();

        $this->assertSame('rejected', $event->result);
        $this->assertSame($this->location->id, $event->work_location_id);
        $this->assertSame('HQ', $event->workLocation->code);
    }

    public function test_late_minutes_respect_the_grace_period(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-03-02 08:20:00'));
        $this->employee->update(['work_schedule_id' => $this->schedule([
            'days' => [1 => ['08:00', '16:00']],
            'grace_minutes' => 15,
        ])->id]);

        $record = app(AttendanceService::class)->checkIn($this->employee, $this->point());

        $this->assertSame(5, $record->late_minutes);
        $this->assertSame(AttendanceStatus::Late, $record->status);
        $this->assertSame('08:00', $record->scheduled_start_at->format('H:i'));
    }

    public function test_checkout_records_overtime_above_the_configured_threshold(): void
    {
        $this->employee->update(['work_schedule_id' => $this->schedule([
            'days' => [1 => ['08:00', '16:00']],
            'break_minutes' => 0,
            'overtime_minimum_minutes' => 30,
        ])->id]);

        $service = app(AttendanceService::class);
        $service->checkIn($this->employee, $this->point());

        Carbon::setTestNow(Carbon::parse('2026-03-02 17:30:00'));
        $record = $service->checkOut($this->employee, $this->point());

        $this->assertSame(570, $record->worked_minutes);
        $this->assertSame(90, $record->overtime_minutes);
        $this->assertSame(AttendanceStatus::Overtime, $record->status);
    }

    public function test_checkout_records_early_leave_minutes(): void
    {
        $this->employee->update(['work_schedule_id' => $this->schedule([
            'days' => [1 => ['08:00', '16:00']],
            'break_minutes' => 0,
            'early_leave_grace_minutes' => 10,
        ])->id]);

        $service = app(AttendanceService::class);
        $service->checkIn($this->employee, $this->point());

        Carbon::setTestNow(Carbon::parse('2026-03-02 15:20:00'));
        $record = $service->checkOut($this->employee, $this->point());

        $this->assertSame(30, $record->early_leave_minutes);
    }

    public function test_mark_absences_creates_records_only_for_expected_working_days(): void
    {
        $schedule = $this->schedule(['days' => [1 => ['08:00', '16:00']]]);
        $this->employee->update(['work_schedule_id' => $schedule->id]);

        $created = app(AttendanceService::class)->markAbsences(Carbon::parse('2026-03-02'));

        $this->assertSame(1, $created);
        $absent = AttendanceRecord::query()->where('employee_id', $this->employee->id)->firstOrFail();

        $this->assertSame('2026-03-02', $absent->work_date->toDateString());
        $this->assertSame(AttendanceStatus::Absent, $absent->status);

        $this->assertSame(0, app(AttendanceService::class)->markAbsences(Carbon::parse('2026-03-06')));
    }

    public function test_mark_absences_skips_official_holidays(): void
    {
        $this->employee->update(['work_schedule_id' => $this->schedule(['days' => [1 => ['08:00', '16:00']]])->id]);

        OfficialHoliday::query()->create([
            'name_ar' => 'عيد',
            'start_date' => '2026-03-02',
            'end_date' => '2026-03-02',
            'type' => 'public',
            'applies_to_all_locations' => true,
            'is_active' => true,
        ]);

        $this->assertSame(0, app(AttendanceService::class)->markAbsences(Carbon::parse('2026-03-02')));
    }

    public function test_justifying_late_minutes_updates_the_record_and_audits_the_change(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-03-02 08:40:00'));
        $this->employee->update(['work_schedule_id' => $this->schedule([
            'days' => [1 => ['08:00', '16:00']],
            'grace_minutes' => 0,
        ])->id]);

        $record = app(AttendanceService::class)->checkIn($this->employee, $this->point());
        $this->assertSame(40, $record->late_minutes);

        $updated = app(AttendanceService::class)->justifyLate($record, 25, 'عطل مروري');

        $this->assertSame(40, $updated->raw_late_minutes);
        $this->assertSame(25, $updated->justified_minutes);
        $this->assertSame(15, $updated->late_minutes);
        $this->assertSame(AttendanceStatus::Late, $updated->status);
        $this->assertDatabaseHas('attendance_adjustments', [
            'attendance_record_id' => $record->id,
            'reason' => 'عطل مروري',
        ]);
    }

    public function test_admin_can_create_a_schedule_with_per_day_rules(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $admin = User::query()->where('email', 'admin@maggadit.ly')->firstOrFail();

        $response = $this->actingAs($admin)->post(route('admin.schedules.store'), [
            'code' => 'TST',
            'name' => 'جدول اختبار',
            'name_en' => 'Test Schedule',
            'type' => 'shift',
            'daily_hours' => 8,
            'start_time' => '08:00',
            'end_time' => '16:00',
            'grace_minutes' => 15,
            'break_minutes' => 60,
            'punch_in_from' => '07:00',
            'punch_in_to' => '09:30',
            'is_active' => 1,
            'days' => [
                1 => ['is_working_day' => 1, 'start_time' => '16:00', 'end_time' => '00:00', 'grace_minutes' => 10, 'break_minutes' => 45],
                2 => ['start_time' => '08:00', 'end_time' => '16:00'],
            ],
        ]);

        $schedule = WorkSchedule::query()->where('code', 'TST')->firstOrFail();

        $response->assertRedirect(route('admin.schedules.show', $schedule));

        $this->assertSame([1], $schedule->work_days);
        $this->assertTrue($schedule->days()->where('weekday', 1)->first()->crosses_midnight);
        $this->assertSame('16:00', substr((string) $schedule->days()->where('weekday', 1)->first()->start_time, 0, 5));
        $this->assertFalse($schedule->days()->where('weekday', 5)->first()->is_working_day);
    }

    public function test_schedule_pages_are_protected_by_permissions(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $employeeUser = User::factory()->create();
        $employeeUser->assignRole('employee');
        $this->actingAs($employeeUser)->get(route('admin.schedules.index'))->assertForbidden();

        $admin = User::query()->where('email', 'admin@maggadit.ly')->firstOrFail();
        $this->actingAs($admin)->get(route('admin.schedules.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.schedules.assign'))->assertOk();
    }

    public function test_admin_can_assign_employees_to_a_schedule_with_history(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $admin = User::query()->where('email', 'admin@maggadit.ly')->firstOrFail();
        $schedule = $this->schedule(['days' => [1 => ['08:00', '16:00']]]);

        $this->actingAs($admin)->post(route('admin.schedules.assign.store'), [
            'work_schedule_id' => $schedule->id,
            'employee_ids' => [$this->employee->id],
            'effective_from' => '2026-03-01 00:00:00',
            'reason' => 'نقل إلى الوردية الصباحية',
        ])->assertRedirect(route('admin.schedules.assign'));

        $this->assertSame($schedule->id, $this->employee->fresh()->work_schedule_id);
        $this->assertDatabaseHas('employee_schedule_assignments', [
            'employee_id' => $this->employee->id,
            'work_schedule_id' => $schedule->id,
            'effective_from' => '2026-03-01 00:00:00',
        ]);

        $this->assertSame('08:00', app(WorkScheduleResolver::class)
            ->for($this->employee->fresh(), Carbon::parse('2026-03-02'))
            ->start->format('H:i'));
    }

    public function test_attendance_record_is_not_created_twice_for_same_day(): void
    {
        $this->employee->update(['work_schedule_id' => $this->schedule(['days' => [1 => ['08:00', '16:00']]])->id]);

        $service = app(AttendanceService::class);
        $service->checkIn($this->employee, $this->point());

        $this->expectException(AttendanceException::class);
        $service->checkIn($this->employee, $this->point());
    }

    /**
     * @param  array<string, mixed>  $options
     */
    private function schedule(array $options): WorkSchedule
    {
        $schedule = WorkSchedule::query()->create([
            'name' => 'جدول اختبار',
            'type' => 'shift',
            'daily_hours' => 8,
            'start_time' => '08:00',
            'end_time' => '16:00',
            'grace_minutes' => $options['grace_minutes'] ?? 0,
            'break_minutes' => $options['break_minutes'] ?? 0,
            'punch_in_from' => $options['punch_in_from'] ?? null,
            'punch_in_to' => $options['punch_in_to'] ?? null,
            'punch_out_from' => null,
            'punch_out_to' => null,
            'early_leave_grace_minutes' => $options['early_leave_grace_minutes'] ?? 0,
            'overtime_minimum_minutes' => $options['overtime_minimum_minutes'] ?? 0,
            'work_days' => array_keys($options['days']),
            'is_active' => true,
        ]);

        foreach (range(0, 6) as $weekday) {
            $times = $options['days'][$weekday] ?? null;

            $schedule->days()->create([
                'weekday' => $weekday,
                'is_working_day' => $times !== null,
                'start_time' => $times[0] ?? null,
                'end_time' => $times[1] ?? null,
                'grace_minutes' => $times ? $schedule->grace_minutes : null,
                'break_minutes' => $times ? $schedule->break_minutes : null,
                'crosses_midnight' => $times !== null && $times[1] <= $times[0],
            ]);
        }

        return $schedule;
    }

    private function point(): GeoPoint
    {
        return new GeoPoint(
            latitude: 32.8872,
            longitude: 13.1913,
            accuracy: 10,
            isMock: false,
            device: 'test-device',
            ip: '127.0.0.1',
        );
    }
}
