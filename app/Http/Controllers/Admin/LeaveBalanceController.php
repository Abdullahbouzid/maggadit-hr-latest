<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LeaveTransactionType;
use App\Enums\LeaveUnit;
use App\Models\Employee;
use App\Models\EmployeeLeaveBalance;
use App\Models\LeaveBalanceTransaction;
use App\Models\LeaveType;
use App\Services\Audit\AuditLogger;
use App\Services\Leave\LeaveBalanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LeaveBalanceController extends Controller
{
    public function index(Request $request): View
    {
        $year = $request->integer('year') ?: (int) now()->year;

        // One row per employee for the selected year; the per-type breakdown
        // lives on the employee page.
        $query = EmployeeLeaveBalance::query()
            ->selectRaw('employee_id, MAX(year) as year, COUNT(DISTINCT leave_type_id) as types_count, SUM(balance_minutes) as balance_minutes, SUM(used_minutes) as used_minutes, SUM(carried_minutes) as carried_minutes')
            ->with(['employee.department', 'employee.workLocation'])
            ->where('year', $year)
            ->when($request->filled('type'), fn ($q) => $q->where('leave_type_id', $request->integer('type')))
            ->when($request->filled('q'), function ($q) use ($request): void {
                $term = $request->string('q');
                $q->whereHas('employee', fn ($sub) => $sub->search($term));
            })
            ->groupBy('employee_id')
            ->orderByDesc('balance_minutes');

        return view('admin.leave-balances.index', [
            'year' => $year,
            'years' => EmployeeLeaveBalance::query()->distinct()->orderByDesc('year')->pluck('year')
                ->push((int) now()->year)->unique()->sortDesc()->values(),
            'balances' => $query->paginate(15)->withQueryString(),
            'types' => LeaveType::query()->orderBy('sort_order')->get(),
            'units' => LeaveUnit::cases(),
            'operations' => LeaveTransactionType::cases(),
            'transactions' => LeaveBalanceTransaction::query()
                ->with(['employee', 'leaveType', 'createdBy'])
                ->latest()
                ->limit(10)
                ->get(),
        ]);
    }

    public function chargeForm(Request $request): View
    {
        abort_unless($request->user()->can('leave-balances.charge'), 403);

        $selectedEmployee = $request->integer('employee') ?: null;

        return view('admin.leave-balances.charge', [
            'employees' => Employee::query()->orderBy('full_name_ar')->get(),
            'types' => LeaveType::query()->orderBy('sort_order')->get(),
            'units' => LeaveUnit::cases(),
            'operations' => LeaveTransactionType::cases(),
            'selectedEmployee' => $selectedEmployee,
            'employee' => $selectedEmployee !== null ? Employee::query()->find($selectedEmployee) : null,
            'balances' => $selectedEmployee !== null
                ? EmployeeLeaveBalance::query()
                    ->where('employee_id', $selectedEmployee)
                    ->where('year', (int) \Illuminate\Support\Carbon::now()->year)
                    ->get()
                    ->keyBy('leave_type_id')
                : collect(),
            'recentTransactions' => $selectedEmployee !== null
                ? LeaveBalanceTransaction::query()
                    ->with(['leaveType', 'createdBy'])
                    ->where('employee_id', $selectedEmployee)
                    ->latest()
                    ->limit(8)
                    ->get()
                : collect(),
        ]);
    }

    public function show(Employee $employee): View
    {
        return view('admin.leave-balances.show', [
            'employee' => $employee->load(['department', 'workLocation']),
            'balances' => EmployeeLeaveBalance::query()
                ->with('leaveType')
                ->where('employee_id', $employee->id)
                ->orderByDesc('year')
                ->get(),
            'transactions' => LeaveBalanceTransaction::query()
                ->with(['leaveType', 'createdBy'])
                ->where('employee_id', $employee->id)
                ->latest()
                ->limit(30)
                ->get(),
        ]);
    }

    public function charge(Request $request, LeaveBalanceService $service): RedirectResponse
    {
        abort_unless($request->user()->can('leave-balances.charge'), 403);

        $data = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'type' => ['required', 'in:add,deduct,correction'],
            'unit' => ['required', 'in:days,hours,half_day'],
            'reason' => ['required', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*' => ['nullable', 'numeric', 'min:0.5'],
        ], [
            'items.required' => __('اختر نوع إجازة واحداً على الأقل وحدّد الكمية.'),
        ]);

        $employee = Employee::query()->findOrFail($data['employee_id']);
        $operation = LeaveTransactionType::from($data['type']);
        $unit = LeaveUnit::from($data['unit']);

        $items = collect($data['items'])
            ->filter(fn ($quantity): bool => $quantity !== null && $quantity !== '')
            ->map(fn ($quantity, $typeId): array => [(int) $typeId, (float) $quantity]);

        if ($items->isEmpty()) {
            return back()->withInput()->withErrors(['items' => __('اختر نوع إجازة واحداً على الأقل وحدّد الكمية.')]);
        }

        $types = LeaveType::query()->whereIn('id', $items->keys())->get()->keyBy('id');

        try {
            $transactions = DB::transaction(function () use ($items, $types, $employee, $operation, $unit, $data, $request, $service) {
                return $items->map(function (array $item) use ($types, $employee, $operation, $unit, $data, $request, $service) {
                    [$typeId, $quantity] = $item;
                    $type = $types->get($typeId);

                    if ($type === null) {
                        throw new \InvalidArgumentException(__('نوع إجازة غير معروف.'));
                    }

                    return $service->charge($employee, $type, $operation, $quantity, $unit, $data['reason'], $request->user());
                });
            });
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['items' => $e->getMessage()]);
        }

        AuditLogger::log(
            'leave-balance.charged',
            __('حركة رصيد إجازات (').$data['type'].__(') للموظف ').$employee->full_name_ar,
            $transactions->first(),
            [
                'items' => $items->map(fn (array $item): array => ['leave_type_id' => $item[0], 'quantity' => $item[1]])->all(),
                'unit' => $data['unit'],
                'reason' => $data['reason'],
            ],
        );

        return redirect()
            ->route('admin.leave-balances.show', $employee)
            ->with('status', __('تم تحديث :count رصيد وتسجيل الحركات في سجل الأرصدة.', ['count' => $transactions->count()]));
    }
}
