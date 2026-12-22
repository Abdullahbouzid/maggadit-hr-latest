<?php

namespace Tests\Feature;

use App\DTOs\GeoPoint;
use App\Exceptions\AttendanceException;
use App\Models\AttendanceEvent;
use App\Models\Employee;
use App\Models\User;
use App\Models\WorkLocation;
use App\Services\Attendance\AttendanceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class RejectedAttemptDedupeTest extends TestCase
{
    use RefreshDatabase;

    private Employee $employee;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-03-02 08:05:00'));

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
            'employee_number' => 'EMP-0200',
            'full_name_ar' => 'موظف خارج النطاق',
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

    public function test_only_the_first_rejected_attempt_per_day_is_stored(): void
    {
        $service = app(AttendanceService::class);
        $far = new GeoPoint(32.9100, 13.2200, 12.0);

        for ($i = 0; $i < 3; $i++) {
            try {
                $service->checkIn($this->employee, $far);
                $this->fail('Expected the punch to be rejected.');
            } catch (AttendanceException) {
                // expected
            }

            Carbon::setTestNow(Carbon::parse('2026-03-02 08:05:00')->addMinutes($i + 1));
        }

        $events = AttendanceEvent::query()->where('employee_id', $this->employee->id)->get();

        $this->assertCount(1, $events);
        $this->assertSame('rejected', $events->first()->result);
        $this->assertSame(3, $events->first()->meta['attempts']);
    }
}
