<?php

namespace App\Http\Controllers\Admin;

use App\Models\Employee;
use App\Models\WorkLocation;
use App\Services\Attendance\AttendanceService;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

    public function sync(Request $request, Employee $employee): RedirectResponse
    {
        abort_unless($request->user()->can('employees.transfer'), 403);

        $data = $request->validate([
            'locations' => ['array'],
            'locations.*' => ['integer', 'exists:work_locations,id'],
            'primary' => ['nullable', 'integer', 'exists:work_locations,id'],
            'valid_from' => ['nullable', 'date'],
            'valid_to' => ['nullable', 'date', 'after_or_equal:valid_from'],
        ]);

        $ids = collect($data['locations'] ?? [])->map(fn ($id) => (int) $id)->unique()->values();
        $primaryId = (int) ($data['primary'] ?? 0);

        if ($primaryId > 0) {
            $ids->push($primaryId);
        }

        $ids = $ids->unique()->values();
        $primaryId = $primaryId > 0 ? $primaryId : (int) ($employee->work_location_id ?? $ids->first());

        DB::transaction(function () use ($employee, $ids, $primaryId, $data): void {
            $employee->locations()->sync(
                $ids->mapWithKeys(fn (int $id) => [$id => [
                    'is_primary' => $id === $primaryId,
                    'valid_from' => $data['valid_from'] ?? null,
                    'valid_to' => $data['valid_to'] ?? null,
                ]])->all()
            );

            if ($primaryId > 0) {
                $employee->forceFill(['work_location_id' => $primaryId])->save();
            }
        });

        AuditLogger::log(
            'employee.locations.synced',
            __('تحديث مواقع العمل المسموح بها للموظف ').$employee->full_name_ar,
            $employee,
            ['locations' => $ids->all(), 'primary' => $primaryId],
        );

        return redirect()
            ->route('admin.transfers.locations', ['employee' => $employee->id])
            ->with('status', __('تم تحديث مواقع العمل: يمكن للموظف البصم من أي موقع مسند له ضمن نطاقه الجغرافي.'));
    }
}
