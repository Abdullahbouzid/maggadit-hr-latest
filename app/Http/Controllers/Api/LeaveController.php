<?php

namespace App\Http\Controllers\Api;

use App\Enums\LeaveRequestStatus;
use App\Exceptions\LeaveException;
use App\Http\Requests\Api\StoreLeaveRequest;
use App\Models\Employee;
use App\Models\EmployeeLeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Services\Leave\LeaveBalanceService;
use App\Services\Leave\LeaveRequestService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LeaveController extends Controller
{
    public function __construct(
        private readonly LeaveRequestService $requests,
        private readonly LeaveBalanceService $balances,
    ) {}

    public function balances(Request $request): JsonResponse
    {
        $employee = $this->employee($request);
        $year = (int) ($request->integer('year') ?: now()->year);

        $balances = EmployeeLeaveBalance::query()
            ->where('employee_id', $employee->id)
            ->where('year', $year)
            ->with('leaveType')
            ->get()
            ->map(fn (EmployeeLeaveBalance $b) => [
                'leave_type_id' => $b->leave_type_id,
                'leave_type' => $b->leaveType->display_name,
                'year' => $b->year,
                'balance_days' => round($b->balance_minutes / 60 / max((float) $employee->daily_hours, 1), 2),
                'balance_hours' => round($b->balance_minutes / 60, 2),
                'used_days' => round($b->used_minutes / 60 / max((float) $employee->daily_hours, 1), 2),
                'annual_days' => (float) $b->leaveType->annual_days,
            ]);

        return response()->json(['data' => $balances]);
    }

    public function types(): JsonResponse
    {
        $types = LeaveType::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(fn (LeaveType $t) => [
                'id' => $t->id,
                'name' => $t->display_name,
                'annual_days' => (float) $t->annual_days,
                'accrual_mode' => $t->accrual_mode?->value ?? 'yearly',
                'carry_over' => (bool) $t->carry_over,
                'max_carry_over_days' => $t->max_carry_over_days !== null ? (float) $t->max_carry_over_days : null,
                'requires_approval' => (bool) $t->requires_approval,
                'deducts_balance' => (bool) $t->deducts_balance,
            ]);

        return response()->json(['data' => $types]);
    }

    public function index(Request $request): JsonResponse
    {
        $employee = $this->employee($request);

        $requests = LeaveRequest::query()
            ->where('employee_id', $employee->id)
            ->with('leaveType')
            ->latest('submitted_at')
            ->paginate(20);

        return response()->json([
            'data' => $requests->getCollection()->map(fn (LeaveRequest $r) => $this->payload($r)),
            'meta' => ['current_page' => $requests->currentPage(), 'total' => $requests->total()],
        ]);
    }

    public function store(StoreLeaveRequest $request): JsonResponse
    {
        $employee = $this->employee($request);
        $data = $request->validated();

        if ($request->hasFile('attachment')) {
            $data['attachment_path'] = $request->file('attachment')->store('leave-attachments', 'local');
        }

        try {
            $leave = $this->requests->submit($employee, $data);
        } catch (LeaveException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => __('تم تقديم طلب الإجازة بنجاح وهو قيد الموافقة.'),
            'data' => $this->payload($leave->load('leaveType')),
        ], 201);
    }

    public function cancel(Request $request, LeaveRequest $leave): JsonResponse
    {
        $employee = $this->employee($request);

        abort_unless($leave->employee_id === $employee->id, 403, 'غير مصرح لك بإلغاء هذا الطلب.');

        try {
            $leave = $this->requests->cancel($leave, $request->user());
        } catch (LeaveException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['message' => __('تم إلغاء الطلب.'), 'data' => $this->payload($leave->load('leaveType'))]);
    }

    private function employee(Request $request): Employee
    {
        $employee = $request->user()?->employee;

        abort_if($employee === null, 404, 'لا يوجد ملف موظف مرتبط بهذا الحساب.');

        return $employee;
    }

    private function payload(LeaveRequest $leave): array
    {
        $leave->loadMissing(['leaveType', 'decidedBy', 'approvals.approver']);

        $status = $leave->status instanceof LeaveRequestStatus ? $leave->status : null;

        return [
            'id' => $leave->id,
            'leave_type' => $leave->leaveType?->display_name,
            'start_date' => $leave->start_date->toDateString(),
            'end_date' => $leave->end_date->toDateString(),
            'unit' => $leave->unit->value,
            'days' => (float) $leave->days,
            'hours' => $leave->hours !== null ? (float) $leave->hours : null,
            'reason' => $leave->reason,
            'status' => $status?->value ?? $leave->status,
            'status_label' => $status?->getLabel(),
            'decision_notes' => $leave->decision_notes,
            'decided_by_name' => $leave->decidedBy?->name,
            'decided_at' => $leave->decided_at?->toIso8601String(),
            'has_attachment' => $leave->attachment_path !== null,
            'can_cancel' => in_array($status, [LeaveRequestStatus::Pending, LeaveRequestStatus::Approved], true),
            'approvals' => $leave->approvals
                ->sortBy('level')
                ->map(fn ($approval) => [
                    'level' => (int) $approval->level,
                    'status' => $approval->status,
                    'approver_name' => $approval->approver?->name,
                    'notes' => $approval->notes,
                    'acted_at' => $approval->acted_at?->toIso8601String(),
                ])
                ->values(),
            'submitted_at' => $leave->submitted_at?->toIso8601String(),
        ];
    }
}
