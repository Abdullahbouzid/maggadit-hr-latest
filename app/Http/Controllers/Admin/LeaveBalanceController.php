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
use Illuminate\View\View;

class LeaveBalanceController extends Controller
{
    public function index(Request $request): View
    {
        $query = EmployeeLeaveBalance::query()->with(['employee', 'leaveType']);

        if ($request->filled('type')) {
            $query->where('leave_type_id', $request->integer('type'));
        }
        if ($request->filled('q')) {
            $term = $request->string('q');
            $query->whereHas('employee', fn ($q) => $q->search($term));
        }

        return view('admin.leave-balances.index', [
            'balances' => $query->orderByDesc('year')->paginate(15)->withQueryString(),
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

        return view('admin.leave-balances.charge', [
            'employees' => Employee::query()->orderBy('full_name_ar')->get(),
            'types' => LeaveType::query()->orderBy('sort_order')->get(),
            'units' => LeaveUnit::cases(),
            'operations' => LeaveTransactionType::cases(),
            'selectedEmployee' => $request->integer('employee') ?: null,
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
            'leave_type_id' => ['required', 'exists:leave_types,id'],
            'type' => ['required', 'in:add,deduct,correction'],
            'quantity' => ['required', 'numeric', 'min:0.5'],
            'unit' => ['required', 'in:days,hours,half_day'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $employee = \App\Models\Employee::query()->findOrFail($data['employee_id']);
        $type = LeaveType::query()->findOrFail($data['leave_type_id']);

        try {
            $transaction = $service->charge(
                $employee,
                $type,
                LeaveTransactionType::from($data['type']),
                (float) $data['quantity'],
                LeaveUnit::from($data['unit']),
                $data['reason'],
                $request->user(),
            );

            AuditLogger::log(
                'leave-balance.charged',
                __('حركة رصيد إجازات (').$data['type'].__(') للموظف ').$employee->full_name_ar,
                $transaction,
                ['quantity' => $data['quantity'], 'unit' => $data['unit'], 'reason' => $data['reason']],
            );
        } catch (\InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['charge' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.leave-balances.show', $employee)
            ->with('status', __('تم تحديث الرصيد وتسجيل الحركة في سجل الأرصدة.'));
    }
}
