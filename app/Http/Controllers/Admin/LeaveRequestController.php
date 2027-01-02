<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\BulkDeletes;

use App\Enums\LeaveRequestStatus;
use App\Exceptions\LeaveException;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Services\Audit\AuditLogger;
use App\Services\Leave\LeaveBalanceService;
use App\Services\Leave\LeaveRequestService;
use Illuminate\Http\RedirectResponse;
use InvalidArgumentException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LeaveRequestController extends Controller
{
    use BulkDeletes;

    public function index(Request $request): View
    {
        $query = LeaveRequest::query()->with(['employee', 'leaveType', 'decidedBy', 'approvals']);

        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }
        if ($request->filled('type')) {
            $query->where('leave_type_id', $request->integer('type'));
        }
        if ($request->filled('q')) {
            $term = $request->string('q');
            $query->whereHas('employee', fn ($q) => $q->search($term));
        }

        return view('admin.leave-requests.index', [
            'requests' => $query->latest('submitted_at')->paginate(15)->withQueryString(),
            'types' => LeaveType::query()->orderBy('sort_order')->get(),
            'statuses' => LeaveRequestStatus::cases(),
            'counts' => [
                'pending' => LeaveRequest::query()->pending()->count(),
                'approved' => LeaveRequest::query()->where('status', 'approved')->count(),
                'rejected' => LeaveRequest::query()->where('status', 'rejected')->count(),
            ],
        ]);
    }

    public function show(LeaveRequest $leave, LeaveBalanceService $balances): View
    {
        $leave->load(['employee.department', 'employee.workLocation', 'leaveType', 'decidedBy', 'approvals.approver']);

        $balanceCheck = null;

        if ($leave->status === LeaveRequestStatus::Pending && $leave->leaveType !== null && $leave->employee !== null) {
            try {
                $balanceCheck = $balances->checkForRequest($leave);
            } catch (\Throwable) {
                $balanceCheck = null;
            }
        }

        return view('admin.leave-requests.show', [
            'leave' => $leave,
            'balanceCheck' => $balanceCheck,
        ]);
    }

    public function rejectForm(LeaveRequest $leave): View
    {
        abort_unless(request()->user()->can('leave-requests.approve'), 403);

        return view('admin.leave-requests.reject', ['leave' => $leave->load(['employee', 'leaveType'])]);
    }

    public function approve(Request $request, LeaveRequest $leave, LeaveRequestService $service): RedirectResponse
    {
        abort_unless($request->user()->can('leave-requests.approve'), 403);

        try {
            $updated = $service->approve($leave, $request->user(), $request->string('notes')->toString() ?: null);
        } catch (LeaveException|InvalidArgumentException $e) {
            return back()->withErrors(['leave' => $e->getMessage()]);
        }

        $final = $updated->status === LeaveRequestStatus::Approved;

        AuditLogger::log(
            $final ? 'leave.approved' : 'leave.manager-approved',
            $final
                ? __('اعتماد طلب إجازة للموظف ').$leave->employee?->full_name_ar
                : __('موافقة المدير المباشر على طلب إجازة للموظف ').$leave->employee?->full_name_ar,
            $leave,
            ['days' => $leave->days],
        );

        return redirect()
            ->route('admin.leave-requests.show', $leave)
            ->with('status', $final
                ? __('تم اعتماد الطلب وخصم الرصيد تلقائياً.')
                : __('تم اعتماد الطلب من المدير المباشر، وهو الآن بانتظار اعتماد الموارد البشرية.'));
    }

    public function reject(Request $request, LeaveRequest $leave, LeaveRequestService $service): RedirectResponse
    {
        abort_unless($request->user()->can('leave-requests.approve'), 403);

        $data = $request->validate(['notes' => ['required', 'string', 'max:500']]);

        try {
            $service->reject($leave, $request->user(), $data['notes']);
        } catch (LeaveException|InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['leave' => $e->getMessage()]);
        }

        return redirect()->route('admin.leave-requests.show', $leave)->with('status', __('تم رفض الطلب دون خصم الرصيد.'));
    }

    public function bulkDestroy(Request $request, LeaveBalanceService $balances): RedirectResponse
    {
        abort_unless($request->user()->can('leave-requests.delete'), 403);
        $deleted = 0;
        $skipped = 0;

        foreach ($this->bulkIds($request) as $id) {
            $leave = LeaveRequest::query()->find($id);
            if ($leave === null) {
                $skipped++;
                continue;
            }
            $employee = $leave->employee?->full_name_ar;
            DB::transaction(function () use ($leave, $request, $balances): void {
                if ($leave->status === LeaveRequestStatus::Approved) {
                    $balances->restoreForRequest($leave, $request->user());
                }
                $leave->approvals()->delete();
                $leave->delete();
            });
            AuditLogger::log('leave.deleted', __('حذف طلب إجازة للموظف ').$employee, null, ['leave_request_id' => $leave->id]);
            $deleted++;
        }

        return redirect()->route('admin.leave-requests.index')->with('status', $this->bulkSummary($deleted, $skipped));
    }

    public function destroy(Request $request, LeaveRequest $leave, LeaveBalanceService $balances): RedirectResponse
    {
        abort_unless($request->user()->can('leave-requests.delete'), 403);

        $employee = $leave->employee?->full_name_ar;

        DB::transaction(function () use ($leave, $request, $balances): void {
            if ($leave->status === LeaveRequestStatus::Approved) {
                $balances->restoreForRequest($leave, $request->user());
            }

            $leave->approvals()->delete();
            $leave->delete();
        });

        AuditLogger::log('leave.deleted', __('حذف طلب إجازة للموظف ').$employee, null, ['leave_request_id' => $leave->id]);

        return redirect()->route('admin.leave-requests.index')->with('status', __('تم حذف طلب الإجازة.'));
    }
}
