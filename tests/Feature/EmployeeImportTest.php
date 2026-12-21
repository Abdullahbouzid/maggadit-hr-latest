<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Employee;
use App\Models\JobPosition;
use App\Models\User;
use App\Models\WorkLocation;
use App\Services\Employees\EmployeeImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use Tests\TestCase;

class EmployeeImportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Department $department;

    private JobPosition $position;

    private WorkLocation $location;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create();
        $this->admin->assignRole('super_admin');

        $this->department = Department::query()->create(['code' => 'PRD', 'name_ar' => 'الإنتاج', 'is_active' => true]);
        $this->position = JobPosition::query()->create([
            'code' => 'OPR',
            'title_ar' => 'عامل إنتاج',
            'department_id' => $this->department->id,
            'is_active' => true,
        ]);
        $this->location = WorkLocation::query()->create([
            'code' => 'HQ',
            'name_ar' => 'المقر الرئيسي',
            'latitude' => 32.8872,
            'longitude' => 13.1913,
            'geofence_radius_m' => 100,
            'is_active' => true,
        ]);
    }

    public function test_import_page_renders_both_cards(): void
    {
        $this->actingAs($this->admin)
            ->get('/admin/employees/import')
            ->assertOk()
            ->assertSee(__('تنزيل القالب (Excel)'))
            ->assertSee(__('بدء الاسترداد'));
    }

    public function test_template_download_returns_an_excel_file(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/employees/import/template');

        $response->assertOk();
        $this->assertStringContainsString(
            'spreadsheetml',
            (string) $response->headers->get('content-type'),
        );
    }

    public function test_csv_import_creates_employees_and_applies_defaults_to_empty_cells(): void
    {
        $csv = implode("\n", [
            'الرقم الوظيفي,الاسم بالعربية,الهاتف,القسم,نوع الدوام,الحالة',
            'EMP-9001,سالم أحمد,0911111111,,,',
            'EMP-9002,نورة علي,0922222222,الإنتاج,دوام جزئي,موقوف',
        ]);

        $this->actingAs($this->admin)
            ->post('/admin/employees/import', [
                'file' => UploadedFile::fake()->createWithContent('employees.csv', $csv),
                'department_id' => $this->department->id,
                'job_position_id' => $this->position->id,
                'work_location_id' => $this->location->id,
                'employment_type' => 'full_time',
                'status' => 'active',
            ])
            ->assertRedirect('/admin/employees/import')
            ->assertSessionHas('import_report');

        $defaults = Employee::query()->where('employee_number', 'EMP-9001')->firstOrFail();
        $this->assertSame($this->department->id, $defaults->department_id);
        $this->assertSame($this->position->id, $defaults->job_position_id);
        $this->assertSame($this->location->id, $defaults->work_location_id);
        $this->assertSame('full_time', $defaults->employment_type->value);
        $this->assertSame('active', $defaults->status->value);

        $explicit = Employee::query()->where('employee_number', 'EMP-9002')->firstOrFail();
        $this->assertSame($this->department->id, $explicit->department_id);
        $this->assertSame('part_time', $explicit->employment_type->value);
        $this->assertSame('suspended', $explicit->status->value);
    }

    public function test_import_updates_existing_employee_by_number(): void
    {
        Employee::query()->create([
            'employee_number' => 'EMP-9100',
            'full_name_ar' => 'اسم قديم',
            'hire_date' => '2025-01-01',
        ]);

        $csv = implode("\n", [
            'الرقم الوظيفي,الاسم بالعربية,الهاتف',
            'EMP-9100,اسم محدث,0933333333',
        ]);

        $this->actingAs($this->admin)->post('/admin/employees/import', [
            'file' => UploadedFile::fake()->createWithContent('employees.csv', $csv),
        ])->assertRedirect('/admin/employees/import');

        $employee = Employee::query()->where('employee_number', 'EMP-9100')->firstOrFail();

        $this->assertSame('اسم محدث', $employee->full_name_ar);
        $this->assertSame('0933333333', $employee->phone);
        $this->assertSame(1, Employee::query()->where('employee_number', 'EMP-9100')->count());
    }

    public function test_rows_without_a_name_are_reported_and_skipped(): void
    {
        $csv = implode("\n", [
            'الرقم الوظيفي,الاسم بالعربية',
            'EMP-9201,',
            'EMP-9202,موظف صحيح',
        ]);

        $response = $this->actingAs($this->admin)->post('/admin/employees/import', [
            'file' => UploadedFile::fake()->createWithContent('employees.csv', $csv),
        ]);

        $response->assertRedirect('/admin/employees/import');

        $report = session('import_report');

        $this->assertSame(1, $report['created']);
        $this->assertSame(1, $report['skipped']);
        $this->assertSame(2, $report['errors'][0]['row']);
        $this->assertSame('full_name_ar', $report['errors'][0]['column']);
        $this->assertDatabaseMissing('employees', ['employee_number' => 'EMP-9201']);
    }

    public function test_file_without_employee_number_column_is_rejected(): void
    {
        $csv = implode("\n", ['الاسم بالعربية', 'بدون رقم']);

        $this->actingAs($this->admin)
            ->post('/admin/employees/import', [
                'file' => UploadedFile::fake()->createWithContent('employees.csv', $csv),
            ])
            ->assertSessionHasErrors('file');
    }

    public function test_template_headers_key_on_employee_number_without_national_id(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/employees/import/template');
        $response->assertOk();

        $reader = new XlsxReader();
        $reader->open($response->getFile()->getPathname());
        $headers = [];

        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $headers = array_map(fn ($value) => trim((string) $value), $row->toArray());
                break 2;
            }
        }

        $reader->close();

        $this->assertSame('الرقم الوظيفي', $headers[0]);
        $this->assertContains('الاسم بالعربية', $headers);
        $this->assertNotContains('الرقم الوطني', $headers);
    }

    public function test_import_ignores_a_legacy_national_id_column(): void
    {
        $this->assertFalse(Schema::hasColumn('employees', 'national_id'));

        $csv = implode("\n", [
            'الرقم الوظيفي,الاسم بالعربية,الرقم الوطني',
            'EMP-9301,سالم بلا رقم وطني,11990041800123',
        ]);

        $this->actingAs($this->admin)
            ->post('/admin/employees/import', [
                'file' => UploadedFile::fake()->createWithContent('employees.csv', $csv),
            ])
            ->assertRedirect('/admin/employees/import')
            ->assertSessionHas('import_report');

        $employee = Employee::query()->where('employee_number', 'EMP-9301')->firstOrFail();

        $this->assertSame('سالم بلا رقم وطني', $employee->full_name_ar);
        $this->assertArrayNotHasKey('national_id', $employee->getAttributes());
    }

    public function test_downloaded_template_can_be_imported_back(): void
    {
        $download = $this->actingAs($this->admin)->get('/admin/employees/import/template');
        $download->assertOk();

        $bytes = file_get_contents($download->getFile()->getPathname());

        $this->actingAs($this->admin)
            ->post('/admin/employees/import', [
                'file' => UploadedFile::fake()->createWithContent('maggadit-employees-import-template.xlsx', $bytes),
            ])
            ->assertRedirect('/admin/employees/import')
            ->assertSessionHasNoErrors();

        $this->assertSame(1, session('import_report')['created']);
        $this->assertDatabaseHas('employees', ['employee_number' => 'EMP-1001', 'full_name_ar' => 'محمد علي']);
    }

    public function test_importer_detects_xlsx_by_content_when_the_path_has_no_extension(): void
    {
        $download = $this->actingAs($this->admin)->get('/admin/employees/import/template');
        $path = tempnam(sys_get_temp_dir(), 'upload-');
        copy($download->getFile()->getPathname(), $path);

        $report = app(EmployeeImporter::class)->import($path);

        @unlink($path);

        $this->assertSame(1, $report['created']);
        $this->assertSame([], $report['errors']);
        $this->assertDatabaseHas('employees', ['employee_number' => 'EMP-1001']);
    }

    public function test_csv_with_bom_and_semicolon_delimiter_is_accepted(): void
    {
        $csv = implode("\r\n", [
            "\xEF\xBB\xBFالرقم الوظيفي;الاسم بالعربية;الهاتف",
            'EMP-9401;سالم الفاصلة المنقوطة;0914444444',
        ]);

        $this->actingAs($this->admin)
            ->post('/admin/employees/import', [
                'file' => UploadedFile::fake()->createWithContent('employees.csv', $csv),
            ])
            ->assertRedirect('/admin/employees/import')
            ->assertSessionHasNoErrors();

        $employee = Employee::query()->where('employee_number', 'EMP-9401')->firstOrFail();
        $this->assertSame('سالم الفاصلة المنقوطة', $employee->full_name_ar);
        $this->assertSame('0914444444', $employee->phone);
    }

    public function test_import_requires_permission(): void
    {
        $employee = User::factory()->create();

        $this->actingAs($employee)->get('/admin/employees/import')->assertForbidden();
    }
}
