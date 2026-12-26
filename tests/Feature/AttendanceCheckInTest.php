<?php

namespace Tests\Feature;

use App\DTOs\GeoPoint;
use App\Enums\AttendanceStatus;
use App\Exceptions\AttendanceException;
use App\Models\Employee;
use App\Models\User;
use App\Models\WorkLocation;
use App\Services\Attendance\AttendanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AttendanceCheckInTest extends TestCase
{
    use RefreshDatabase;

    private Employee $employee;

    private WorkLocation $location;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-03-02 08:00:00'));

        $this->location = WorkLocation::query()->create([
            'code' => 'HQ',
            'name_ar' => 'المقر الرئيسي',
            'latitude' => 32.8872,
            'longitude' => 13.1913,
            'geofence_radius_m' => 100,
            'is_active' => true,
        ]);

        $user = User::factory()->create();

        $this->employee = Employee::query()->create([
            'user_id' => $user->id,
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

    public function test_employee_can_check_in_inside_geofence(): void
    {
        $record = app(AttendanceService::class)->checkIn($this->employee, $this->point(32.8874, 13.1915));

        $this->assertSame(AttendanceStatus::Present, $record->status);
        $this->assertNotNull($record->check_in_at);
        $this->assertLessThan(100, $record->check_in_distance_m);
    }

    public function test_check_in_is_rejected_outside_geofence(): void
    {
        $this->expectException(AttendanceException::class);

        try {
            app(AttendanceService::class)->checkIn($this->employee, $this->point(32.9000, 13.2100));
        } catch (AttendanceException $e) {
            $this->assertSame('outside_geofence', $e->reason);
            $this->assertGreaterThan(100, $e->context['distance_m']);

            throw $e;
        }
    }

    public function test_late_arrival_is_calculated_with_grace_period(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-03-02 08:30:00'));

        $record = app(AttendanceService::class)->checkIn($this->employee, $this->point(32.8872, 13.1913));

        $this->assertSame(AttendanceStatus::Late, $record->status);
        $this->assertSame(15, $record->late_minutes);
    }

    public function test_employee_cannot_check_in_twice(): void
    {
        $service = app(AttendanceService::class);
        $service->checkIn($this->employee, $this->point(32.8872, 13.1913));

        $this->expectException(AttendanceException::class);

        try {
            $service->checkIn($this->employee, $this->point(32.8872, 13.1913));
        } catch (AttendanceException $e) {
            $this->assertSame('already_checked_in', $e->reason);

            throw $e;
        }
    }

    public function test_open_punch_from_previous_day_does_not_block_check_in(): void
    {
        $service = app(AttendanceService::class);
        $service->checkIn($this->employee, $this->point(32.8872, 13.1913));

        Carbon::setTestNow(Carbon::parse('2026-03-03 08:00:00'));

        $today = $service->checkIn($this->employee, $this->point(32.8872, 13.1913));

        $this->assertTrue($today->work_date->isSameDay('2026-03-03'));
        $this->assertSame(2, \App\Models\AttendanceRecord::query()->where('employee_id', $this->employee->id)->count());
    }

    public function test_stale_records_are_closed_as_incomplete(): void
    {
        $service = app(AttendanceService::class);
        $record = $service->checkIn($this->employee, $this->point(32.8872, 13.1913));

        Carbon::setTestNow(Carbon::parse('2026-03-04 09:00:00'));

        $closed = $service->closeStaleRecords();

        $record->refresh();

        $this->assertSame(1, $closed);
        $this->assertSame(AttendanceStatus::Incomplete, $record->status);
        $this->assertNull($record->check_out_at);
        $this->assertStringContainsString('لم يُسجَّل الانصراف', (string) $record->notes);
    }

    public function test_stale_command_reports_closed_records(): void
    {
        app(AttendanceService::class)->checkIn($this->employee, $this->point(32.8872, 13.1913));

        Carbon::setTestNow(Carbon::parse('2026-03-04 09:00:00'));

        $this->artisan('hr:close-stale-attendance')
            ->expectsOutput('1 stale attendance record(s) closed.')
            ->assertSuccessful();
    }

    public function test_check_out_calculates_worked_minutes(): void
    {
        $service = app(AttendanceService::class);
        $service->checkIn($this->employee, $this->point(32.8872, 13.1913));

        Carbon::setTestNow(Carbon::parse('2026-03-02 16:00:00'));

        $record = $service->checkOut($this->employee, $this->point(32.8872, 13.1913));

        $this->assertNotNull($record->check_out_at);
        $this->assertSame(480, $record->worked_minutes);
    }

    public function test_mock_location_is_rejected_when_disabled(): void
    {
        config(['hr.attendance.allow_mock_location' => false]);

        $this->expectException(AttendanceException::class);

        try {
            app(AttendanceService::class)->checkIn($this->employee, $this->point(32.8872, 13.1913, mock: true));
        } catch (AttendanceException $e) {
            $this->assertSame('mock_location', $e->reason);

            throw $e;
        }
    }

    public function test_employee_can_check_in_from_a_secondary_assigned_location(): void
    {
        $branch = WorkLocation::query()->create([
            'code' => 'BR-2',
            'name_ar' => 'الفرع الثاني',
            'latitude' => 32.9500,
            'longitude' => 13.2500,
            'geofence_radius_m' => 150,
            'is_active' => true,
        ]);

        $this->employee->locations()->attach($branch->id, ['is_primary' => false]);

        $record = app(AttendanceService::class)->checkIn($this->employee, $this->point(32.9503, 13.2502));

        $this->assertSame($branch->id, $record->work_location_id);
        $this->assertLessThan(150, $record->check_in_distance_m);
    }

    public function test_check_in_is_rejected_when_the_nearest_location_is_not_assigned(): void
    {
        $otherSite = WorkLocation::query()->create([
            'code' => 'FAR',
            'name_ar' => 'موقع غير مسند',
            'latitude' => 32.9500,
            'longitude' => 13.2500,
            'geofence_radius_m' => 200,
            'is_active' => true,
        ]);

        $this->expectException(AttendanceException::class);

        try {
            app(AttendanceService::class)->checkIn($this->employee, $this->point(32.9501, 13.2501));
        } catch (AttendanceException $e) {
            $this->assertSame('outside_geofence', $e->reason);
            $this->assertSame($this->location->name_ar, $e->context['location'] ?? null);
            $this->assertNotContains($otherSite->id, $this->employee->locations()->pluck('work_locations.id')->all());

            throw $e;
        }
    }

    public function test_overtime_below_the_threshold_is_ignored(): void
    {
        config(['hr.attendance.overtime_minimum_minutes' => 30]);

        $service = app(AttendanceService::class);
        $service->checkIn($this->employee, $this->point(32.8872, 13.1913));

        Carbon::setTestNow(Carbon::parse('2026-03-02 16:20:00'));
        $record = $service->checkOut($this->employee, $this->point(32.8872, 13.1913));

        $this->assertSame(0, $record->overtime_minutes);
        $this->assertSame(AttendanceStatus::Present, $record->status);
    }

    public function test_overtime_above_the_threshold_is_counted_in_full(): void
    {
        config(['hr.attendance.overtime_minimum_minutes' => 30]);

        $service = app(AttendanceService::class);
        $service->checkIn($this->employee, $this->point(32.8872, 13.1913));

        Carbon::setTestNow(Carbon::parse('2026-03-02 16:45:00'));
        $record = $service->checkOut($this->employee, $this->point(32.8872, 13.1913));

        $this->assertSame(45, $record->overtime_minutes);
        $this->assertSame(AttendanceStatus::Overtime, $record->status);
    }

    private function point(float $lat, float $lng, bool $mock = false): GeoPoint
    {
        return new GeoPoint($lat, $lng, 10.0, 'Test Device', '127.0.0.1', $mock);
    }
}
