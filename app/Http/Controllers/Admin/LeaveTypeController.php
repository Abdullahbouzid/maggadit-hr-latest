<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\BulkDeletes;

use App\Models\EmployeeLeaveBalance;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class LeaveTypeController extends Controller
{
    use BulkDeletes;

    public function index(Request $request): View
    {
        return view('admin.leave-types.index', [
            'types' => LeaveType::query()->orderBy('sort_order')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.leave-types.create');
    }

    public function edit(LeaveType $leaveType): View
    {
        return view('admin.leave-types.edit', ['leaveType' => $leaveType]);
    }

    public function show(LeaveType $leaveType): View
    {
        return view('admin.leave-types.show', [
            'leaveType' => $leaveType,
            'requests' => LeaveRequest::query()->with('employee')->where('leave_type_id', $leaveType->id)->latest('submitted_at')->limit(10)->get(),
            'balancesCount' => EmployeeLeaveBalance::query()->where('leave_type_id', $leaveType->id)->count(),
            'approvedCount' => LeaveRequest::query()->where('leave_type_id', $leaveType->id)->where('status', 'approved')->count(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('leave-types.create'), 403);

        $leaveType = LeaveType::query()->create($this->validated($request));

        return redirect()->route('admin.leave-types.show', $leaveType)->with('status', __('تمت إضافة نوع الإجازة.'));
    }

    public function update(Request $request, LeaveType $leaveType): RedirectResponse
    {
        abort_unless($request->user()->can('leave-types.update'), 403);

        $leaveType->update($this->validated($request));

        return redirect()->route('admin.leave-types.show', $leaveType)->with('status', __('تم تحديث نوع الإجازة.'));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:leave_types,code,'.($request->route('leaveType')?->id ?? 'NULL')],
            'name_ar' => ['required', 'string', 'max:255'],
            'name_en' => ['nullable', 'string', 'max:255'],
            'annual_days' => ['required', 'numeric', 'min:0', 'max:365'],
            'accrual_mode' => ['nullable', Rule::in(['yearly', 'monthly'])],
            'max_carry_over_days' => ['nullable', 'numeric', 'min:0', 'max:365'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $data['accrual_mode'] = $data['accrual_mode'] ?? 'yearly';

        foreach (['requires_approval', 'deducts_balance', 'carry_over', 'counts_holidays', 'counts_weekends', 'is_paid', 'is_active'] as $flag) {
            $data[$flag] = $request->boolean($flag);
        }

        return $data;
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('leave-types.delete'), 403);
        $deleted = 0;
        $skipped = 0;

        foreach ($this->bulkIds($request) as $id) {
            $leaveType = LeaveType::query()->find($id);
            if ($leaveType === null || $leaveType->balances()->exists() || $leaveType->requests()->exists()) {
                $skipped++;
                continue;
            }
            $leaveType->delete();
            AuditLogger::log('leave-type.deleted', __('حذف نوع إجازة: ').$leaveType->name_ar, $leaveType);
            $deleted++;
        }

        return redirect()->route('admin.leave-types.index')->with('status', $this->bulkSummary($deleted, $skipped));
    }

    public function destroy(Request $request, LeaveType $leaveType): RedirectResponse
    {
        abort_unless($request->user()->can('leave-types.delete'), 403);

        if ($leaveType->balances()->exists() || $leaveType->requests()->exists()) {
            return back()->withErrors(['leave_type' => __('لا يمكن حذف نوع إجازة له أرصدة أو طلبات مسجلة. أوقفه بدلاً من حذفه.')]);
        }

        $leaveType->delete();

        AuditLogger::log('leave-type.deleted', __('حذف نوع إجازة: ').$leaveType->name_ar, $leaveType);

        return redirect()->route('admin.leave-types.index')->with('status', __('تم حذف نوع الإجازة.'));
    }
}
