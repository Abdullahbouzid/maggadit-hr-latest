<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EmployeeStatus;
use App\Models\Department;
use App\Models\JobPosition;
use App\Models\WorkLocation;
use App\Services\Audit\AuditLogger;
use App\Services\Employees\EmployeeImporter;
use App\Services\Employees\ImportRowException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Illuminate\View\View;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

class EmployeeImportController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->can('employees.create'), 403);

        return view('admin.employees.import', [
            'departments' => Department::query()->orderBy('name_ar')->get(),
            'positions' => JobPosition::query()->orderBy('title_ar')->get(),
            'locations' => WorkLocation::query()->orderBy('name_ar')->get(),
            'statuses' => EmployeeStatus::cases(),
            'report' => $request->session()->get('import_report'),
        ]);
    }

    public function template(Request $request): BinaryFileResponse
    {
        abort_unless($request->user()->can('employees.create'), 403);

        $path = tempnam(sys_get_temp_dir(), 'employees-template-').'.xlsx';

        $writer = new Writer();
        $writer->openToFile($path);

        $writer->addRow(Row::fromValues([
            'الرقم الوظيفي',
            'الاسم بالعربية',
            'الاسم بالإنجليزية',
            'الهاتف',
            'البريد الإلكتروني',
            'الجنس',
            'تاريخ التوظيف',
            'القسم',
            'المسمى الوظيفي',
            'موقع العمل',
            'المدير المباشر',
            'نوع الدوام',
            'الحالة',
            'ملاحظات',
        ]));

        $writer->addRow(Row::fromValues([
            'EMP-1001',
            'محمد علي',
            'Mohamed Ali',
            '0910000000',
            'employee@maggadit.com',
            'ذكر',
            now()->toDateString(),
            Department::query()->orderBy('name_ar')->value('name_ar') ?? '',
            JobPosition::query()->orderBy('title_ar')->value('title_ar') ?? '',
            WorkLocation::query()->orderBy('name_ar')->value('name_ar') ?? '',
            '',
            'دوام كامل',
            'نشط',
            'صف مثال — احذفه قبل الاسترداد',
        ]));

        $writer->addNewSheetAndMakeItCurrent();
        $writer->getCurrentSheet()->setName('القيم المسموحة');
        $writer->addRow(Row::fromValues(['الحالة', 'نوع الدوام', 'الجنس']));

        $statuses = array_map(fn (EmployeeStatus $status): string => $status->getLabel(), EmployeeStatus::cases());
        $types = ['دوام كامل', 'دوام جزئي', 'عقد', 'عن بُعد'];
        $genders = ['ذكر', 'أنثى'];

        $rows = max(count($statuses), count($types), count($genders));
        for ($i = 0; $i < $rows; $i++) {
            $writer->addRow(Row::fromValues([
                $statuses[$i] ?? '',
                $types[$i] ?? '',
                $genders[$i] ?? '',
            ]));
        }

        $writer->close();

        return response()->download($path, 'maggadit-employees-import-template.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }

    public function store(Request $request, EmployeeImporter $importer): RedirectResponse
    {
        abort_unless($request->user()->can('employees.create'), 403);

        $data = $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:5120'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'job_position_id' => ['nullable', 'exists:job_positions,id'],
            'work_location_id' => ['nullable', 'exists:work_locations,id'],
            'employment_type' => ['nullable', 'in:full_time,part_time,contract,remote'],
            'status' => ['nullable', 'in:active,suspended,resigned,terminated'],
            'hire_date' => ['nullable', 'date'],
        ]);

        $defaults = array_filter(
            $data,
            fn ($value, $key): bool => $key !== 'file' && $value !== null && $value !== '',
            ARRAY_FILTER_USE_BOTH,
        );

        $file = $request->file('file');

        try {
            $report = $importer->import(
                $file->getRealPath(),
                $defaults,
                $file->getClientOriginalExtension(),
            );
        } catch (ImportRowException $exception) {
            return redirect()
                ->route('admin.employees.import')
                ->withErrors(['file' => $exception->getMessage()]);
        }

        AuditLogger::log('employee.imported', __('استرداد الموظفين من ملف: :created جديد، :updated تحديث، :skipped متجاوز.', [
            'created' => $report['created'],
            'updated' => $report['updated'],
            'skipped' => $report['skipped'],
        ]));

        return redirect()
            ->route('admin.employees.import')
            ->with('import_report', $report)
            ->with('status', __('تمت معالجة الملف: :created موظف جديد، :updated تحديث.', [
                'created' => $report['created'],
                'updated' => $report['updated'],
            ]));
    }
}
