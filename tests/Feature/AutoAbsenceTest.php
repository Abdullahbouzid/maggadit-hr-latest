<?php

namespace Tests\Feature;

use App\DTOs\GeoPoint;
use App\Enums\AttendanceStatus;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\User;
use App\Models\WorkLocation;
use App\Services\Attendance\AttendanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AutoAbsenceTest extends TestCase
{
    use RefreshDatabase;

    private Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-03-02 08:00:00'));

        $location = WorkLocation::query()->create([
            'code' => 'HQ',
            'name_ar' => 'المقر الرئيسي',
            'latitude' => 32.8872,
            'longitude' => 13.1913,
            'geofence_radius_m' => 100,
            'is_active' => true,
        ]);

        $this->employee = Employee::query()->create([
            'user_id' => User::factory()->create()->id,
            'employee_number' => 'EMP-0100',
            'full_name_ar' => 'موظف الغياب',
            'hire_date' => '2025-01-01',
            'work_location_id' => $location->id,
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

    public function test_no_absence_before_the_threshold(): void
    {
        $this->assertSame(0, app(AttendanceService::class)->markTodaysAbsences(Carbon::parse('2026-03-02 08:59:00')));
        $this->assertSame(0, AttendanceRecord::query()->count());
    }

    public function test_absence_is_created_one_hour_after_shift_start(): void
    {
        $this->assertSame(1, app(AttendanceService::class)->markTodaysAbsences(Carbon::parse('2026-03-02 09:01:00')));

        $record = AttendanceRecord::query()->firstOrFail();
        $this->assertSame(AttendanceStatus::Absent, $record->status);
        $this->assertNull($record->check_in_at);
        $this->assertSame('2026-03-02', $record->work_date->toDateString());
    }

    public function test_absence_job_is_idempotent(): void
    {
        $service = app(AttendanceService::class);

        $this->assertSame(1, $service->markTodaysAbsences(Carbon::parse('2026-03-02 09:01:00')));
        $this->assertSame(0, $service->markTodaysAbsences(Carbon::parse('2026-03-02 10:30:00')));
        $this->assertSame(1, AttendanceRecord::query()->count());
    }

    public function test_late_punch_replaces_the_automatic_absence(): void
    {
        $service = app(AttendanceService::class);
        $service->markTodaysAbsences(Carbon::parse('2026-03-02 09:01:00'));

        Carbon::setTestNow(Carbon::parse('2026-03-02 09:40:00'));
        $record = $service->checkIn($this->employee, new GeoPoint(32.8872, 13.1913, 8.0));

        $this->assertSame(AttendanceStatus::Late, $record->status);
        $this->assertNotNull($record->check_in_at);
        $this->assertSame(1, AttendanceRecord::query()->count());
        $this->assertSame(85, $record->late_minutes);
    }
}
