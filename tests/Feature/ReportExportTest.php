<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\User;
use App\Models\WorkLocation;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ReportExportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::parse('2026-03-02 18:00:00'));
        $this->seed(RolesAndPermissionsSeeder::class);

        $location = WorkLocation::query()->create([
            'code' => 'HQ',
            'name_ar' => 'المقر الرئيسي',
            'latitude' => 32.8872,
            'longitude' => 13.1913,
            'geofence_radius_m' => 100,
            'is_active' => true,
        ]);

        $employee = Employee::query()->create([
            'employee_number' => 'EMP-9001',
            'full_name_ar' => 'موظف التقارير',
            'hire_date' => '2025-01-01',
            'work_location_id' => $location->id,
            'daily_hours' => 8,
            'start_time' => '08:00',
            'end_time' => '16:00',
        ]);

        AttendanceRecord::query()->create([
            'employee_id' => $employee->id,
            'work_location_id' => $location->id,
            'work_date' => '2026-03-02',
            'check_in_at' => '2026-03-02 08:10:00',
            'check_out_at' => '2026-03-02 16:40:00',
            'worked_minutes' => 510,
            'late_minutes' => 0,
            'overtime_minutes' => 30,
            'status' => 'present',
        ]);

        $this->admin = User::query()->where('email', 'admin@maggadit.ly')->firstOrFail();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_report_page_renders_for_authorised_user(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin/reports?from=2026-03-01&to=2026-03-31')
            ->assertOk()
            ->assertSee('موظف التقارير');
    }

    public function test_report_page_is_forbidden_without_permission(): void
    {
        $user = User::factory()->create();
        $user->assignRole('employee');

        $this->actingAs($user)->get('/admin/reports')->assertForbidden();
    }

    public function test_xlsx_export_streams_a_workbook(): void
    {
        $response = $this->actingAs($this->admin)
            ->get('/admin/reports/export?format=xlsx&from=2026-03-01&to=2026-03-31');

        $response->assertOk();
        $this->assertSame(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            $response->headers->get('Content-Type'),
        );
        $this->assertStringStartsWith('PK', $response->streamedContent());
    }

    public function test_pdf_export_returns_a_pdf_document(): void
    {
        $response = $this->actingAs($this->admin)
            ->get('/admin/reports/export?format=pdf&from=2026-03-01&to=2026-03-31');

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_csv_export_respects_filters(): void
    {
        $response = $this->actingAs($this->admin)
            ->get('/admin/reports/export?format=csv&from=2026-03-01&to=2026-03-31&late_only=1');

        $response->assertOk();
        $csv = $response->streamedContent();
        $this->assertStringContainsString('الرقم الوظيفي', $csv);
        $this->assertStringNotContainsString('EMP-9001', $csv);
    }
}
