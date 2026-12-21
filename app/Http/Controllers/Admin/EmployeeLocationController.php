<?php

namespace App\Http\Controllers\Admin;

use App\Models\Employee;
use App\Models\WorkLocation;
use App\Services\Attendance\AttendanceService;
use App\Services\Audit\AuditLogger;
use App\Services\Employees\EmployeeLocationAssigner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmployeeLocationController extends Controller
{
    public function index(Request $request, AttendanceService $attendance): View
    {
        abort_unless($request->user()->can('employees.transfer'), 403);

        $employees = Employee::query()
            ->with(['locations', 'workLocation', 'department'])
            ->orderBy('full_name_ar')
            ->get();

        return view('admin.transfers.locations', [
            'employees' => $employees,
            'locations' => WorkLocation::query()->where('is_active', true)->orderBy('name_ar')->get(),
            'selected' => $request->filled('employee') ? $employees->firstWhere('id', $request->integer('employee')) : null,
            'allowedCounts' => $employees->mapWithKeys(fn (Employee $e) => [$e->id => $attendance->locationsFor($e)->count()]),
        ]);
    }

    public function sync(Request $request, Employee $employee, EmployeeLocationAssigner $assigner): RedirectResponse
    {
        abort_unless($request->user()->can('employees.transfer'), 403);

        $data = $request->validate([
            'locations' => ['array'],
            'locations.*' => ['integer', 'exists:work_locations,id'],
            'primary' => ['nullable', 'integer', 'exists:work_locations,id'],
            'valid_from' => ['nullable', 'date'],
            'valid_to' => ['nullable', 'date', 'after_or_equal:valid_from'],
        ]);

        $result = $assigner->sync(
            $employee,
            $data['locations'] ?? [],
            isset($data['primary']) ? (int) $data['primary'] : null,
            $data['valid_from'] ?? null,
            $data['valid_to'] ?? null,
        );

        AuditLogger::log(
            'employee.locations.synced',
            __('تحديث مواقع العمل المسموح بها للموظف ').$employee->full_name_ar,
            $employee,
            ['locations' => $result['ids'], 'primary' => $result['primary']],
        );

        return redirect()
            ->route('admin.transfers.locations', ['employee' => $employee->id])
            ->with('status', __('تم تحديث مواقع العمل: يمكن للموظف البصم من أي موقع مسند له ضمن نطاقه الجغرافي.'));
    }
}
