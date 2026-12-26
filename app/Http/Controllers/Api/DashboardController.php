<?php

namespace App\Http\Controllers\Api;

use App\Models\AttendanceRecord;
use App\Models\EmployeeLeaveBalance;
use App\Models\LeaveRequest;
use App\Models\OfficialHoliday;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $employee = $request->user()?->employee;

        abort_if($employee === null, 404, 'لا يوجد ملف موظف مرتبط بهذا الحساب.');

        $today = AttendanceRecord::query()
            ->where('employee_id', $employee->id)
            ->whereDate('work_date', Carbon::today())
            ->first();

        $monthRecords = AttendanceRecord::query()
            ->where('employee_id', $employee->id)
            ->whereBetween('work_date', [Carbon::now()->startOfMonth(), Carbon::now()->endOfMonth()])
            ->get();

        $balances = EmployeeLeaveBalance::query()
            ->where('employee_id', $employee->id)
            ->where('year', (int) now()->year)
            ->with('leaveType')
            ->get()
            ->map(fn (EmployeeLeaveBalance $b) => [
                'leave_type' => $b->leaveType->display_name,
                'balance_days' => round($b->balance_minutes / 60 / max((float) $employee->daily_hours, 1), 2),
            ]);

        return response()->json([
            'data' => [
                'today' => $today ? [
                    'check_in_at' => $today->check_in_at?->toIso8601String(),
                    'check_out_at' => $today->check_out_at?->toIso8601String(),
                    'status' => $today->status->value,
                    'status_label' => $today->status->getLabel(),
                ] : null,
                'month' => [
                    'present_days' => $monthRecords->whereIn('status', ['present', 'late', 'overtime'])->count(),
                    'late_minutes' => (int) $monthRecords->sum('late_minutes'),
                    'overtime_minutes' => (int) $monthRecords->sum('overtime_minutes'),
                    'worked_hours' => round($monthRecords->sum('worked_minutes') / 60, 2),
                ],
                'pending_leave_requests' => LeaveRequest::query()
                    ->where('employee_id', $employee->id)
                    ->where('status', 'pending')
                    ->count(),
                'balances' => $balances,
                'upcoming_holidays' => OfficialHoliday::query()
                    ->active()
                    ->whereDate('end_date', '>=', Carbon::today())
                    ->orderBy('start_date')
                    ->limit(3)
                    ->get()
                    ->map(fn (OfficialHoliday $h) => [
                        'name' => $h->display_name,
                        'start_date' => $h->start_date->toDateString(),
                        'end_date' => $h->end_date->toDateString(),
                    ]),
            ],
        ]);
    }
}
