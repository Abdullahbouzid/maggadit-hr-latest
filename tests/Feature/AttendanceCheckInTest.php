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

    private function point(float $lat, float $lng, bool $mock = false): GeoPoint
    {
        return new GeoPoint($lat, $lng, 10.0, 'Test Device', '127.0.0.1', $mock);
    }
}
