<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\BulkDeletes;

use App\Models\Employee;
use App\Models\EmployeeTransfer;
use App\Models\WorkLocation;
use App\Services\Attendance\AttendanceService;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TransferController extends Controller
{
    use BulkDeletes;

    public function index(Request $request, AttendanceService $attendance): View
    {
        abort_unless($request->user()->can('employees.transfer'), 403);

        $employees = Employee::query()
            ->with(['locations', 'workLocation', 'department'])
            ->when($request->filled('q'), fn ($q) => $q->search($request->string('q')))
            ->when($request->filled('location'), function ($q) use ($request) {
                $id = $request->integer('location');
                $q->where(fn ($inner) => $inner
                    ->where('work_location_id', $id)
                    ->orWhereHas('locations', fn ($l) => $l->where('work_locations.id', $id)));
            })
            ->orderBy('full_name_ar')
            ->paginate(20)
            ->withQueryString();

        return view('admin.transfers.index', [
            'employees' => $employees,
            'locations' => WorkLocation::query()->where('is_active', true)->orderBy('name_ar')->get(),
            'allowedCounts' => $employees->getCollection()
                ->mapWithKeys(fn (Employee $e) => [$e->id => $attendance->locationsFor($e)->count()]),
            'assignedTotal' => DB::table('employee_work_locations')->count(),
        ]);
    }

    public function history(Request $request): View
    {
        $query = EmployeeTransfer::query()->with(['employee', 'fromLocation', 'toLocation'])->latest('transferred_at');

        if ($request->filled('q')) {
            $term = $request->string('q');
            $query->whereHas('employee', fn ($q) => $q->search($term));
        }

        return view('admin.transfers.history', [
            'transfers' => $query->paginate(20)->withQueryString(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.transfers.create', [
            'employees' => Employee::query()->with('workLocation')->orderBy('full_name_ar')->get(),
            'locations' => WorkLocation::query()->where('is_active', true)->orderBy('name_ar')->get(),
            'selectedEmployee' => $request->integer('employee') ?: null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('employees.transfer'), 403);

        $data = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'to_location_id' => ['required', 'exists:work_locations,id'],
            'transferred_at' => ['required', 'date'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $employee = Employee::query()->findOrFail($data['employee_id']);

        if ((int) $employee->work_location_id === (int) $data['to_location_id']) {
            return back()->withInput()->withErrors(['to_location_id' => __('الموظف مسجّل بالفعل في هذا الموقع.')]);
        }

        $transfer = DB::transaction(function () use ($employee, $data, $request): EmployeeTransfer {
            $transfer = EmployeeTransfer::query()->create([
                'employee_id' => $employee->id,
                'from_location_id' => $employee->work_location_id,
                'to_location_id' => $data['to_location_id'],
                'transferred_at' => $data['transferred_at'],
                'reason' => $data['reason'] ?? null,
                'created_by' => $request->user()->id,
            ]);

            $employee->update(['work_location_id' => $data['to_location_id']]);

            AuditLogger::log('employee.transferred', __('نقل الموظف ').$employee->full_name_ar.__(' إلى موقع جديد'), $transfer);

            return $transfer;
        });

        return redirect()->route('admin.transfers.show', $transfer)->with('status', __('تم تسجيل نقل الموظف وتحديث موقعه الأساسي.'));
    }

    public function show(EmployeeTransfer $transfer): View
    {
        return view('admin.transfers.show', [
            'transfer' => $transfer->load(['employee.department', 'fromLocation', 'toLocation', 'createdBy']),
        ]);
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('employees.transfer'), 403);
        $deleted = 0;
        $skipped = 0;
        $ids = $this->bulkIds($request);
        $transfers = EmployeeTransfer::query()->whereIn('id', $ids)->orderByDesc('transferred_at')->orderByDesc('id')->get();

        foreach ($transfers as $transfer) {
            $latest = EmployeeTransfer::query()->where('employee_id', $transfer->employee_id)->orderByDesc('transferred_at')->orderByDesc('id')->first();
            if (! $latest || $latest->id !== $transfer->id) {
                $skipped++;
                continue;
            }
            DB::transaction(function () use ($transfer): void {
                $transfer->employee?->update(['work_location_id' => $transfer->from_location_id]);
                $transfer->delete();
            });
            AuditLogger::log('employee.transfer.deleted', __('حذف سجل نقل موظف وإرجاع موقعه السابق'), null, ['transfer_id' => $transfer->id]);
            $deleted++;
        }

        $skipped += count($ids) - $transfers->count();

        return redirect()->route('admin.transfers.history')->with('status', $this->bulkSummary($deleted, $skipped));
    }

    public function destroy(Request $request, EmployeeTransfer $transfer): RedirectResponse
    {
        abort_unless($request->user()->can('employees.transfer'), 403);

        $latest = EmployeeTransfer::query()
            ->where('employee_id', $transfer->employee_id)
            ->orderByDesc('transferred_at')
            ->orderByDesc('id')
            ->first();

        if (! $latest || $latest->id !== $transfer->id) {
            return back()->withErrors(['transfer' => __('يمكن حذف آخر عملية نقل فقط، حفاظاً على تسلسل سجل التنقلات.')]);
        }

        DB::transaction(function () use ($transfer): void {
            $transfer->employee?->update(['work_location_id' => $transfer->from_location_id]);
            $transfer->delete();
        });

        AuditLogger::log('employee.transfer.deleted', __('حذف سجل نقل موظف وإرجاع موقعه السابق'), null, ['transfer_id' => $transfer->id]);

        return redirect()->route('admin.transfers.index')->with('status', __('تم حذف سجل النقل وإرجاع الموقع السابق للموظف.'));
    }
}
