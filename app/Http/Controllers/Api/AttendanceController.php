<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\AttendanceException;
use App\Http\Requests\Api\CheckInRequest;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Services\Attendance\AttendanceService;
use App\Services\Attendance\MissedCheckoutService;
use App\Services\Notifications\NotificationService;
use App\Services\Schedule\WorkScheduleResolver;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class AttendanceController extends Controller
{
    public function __construct(
        private readonly AttendanceService $attendance,
        private readonly WorkScheduleResolver $schedules,
        private readonly NotificationService $notifications,
        private readonly MissedCheckoutService $missedCheckouts,
    ) {}

    public function today(Request $request): JsonResponse
    {
        $employee = $this->employee($request);
        $record = $this->attendance->todayRecord($employee);
        $locations = $this->attendance->locationsFor($employee);
        $location = $record?->workLocation ?? $locations->firstWhere('id', $employee->work_location_id) ?? $locations->first();
        $now = Carbon::now();
        $rule = $this->schedules->for($employee, $now);

        return response()->json([
            'data' => [
                'record' => $record ? $this->recordPayload($record) : null,
                'is_checked_in' => $record?->check_in_at !== null && $record?->check_out_at === null,
                'work_location' => $location ? [
                    'id' => $location->id,
                    'name' => $location->display_name,
                    'city' => $location->city,
                    'address' => $location->address,
                    ...$location->geofencePayload(),
                ] : null,
                'work_locations' => $locations->map(fn ($item) => [
                    'id' => $item->id,
                    'name' => $item->display_name,
                    'city' => $item->city,
                    'address' => $item->address,
                    ...$item->geofencePayload(),
                    'is_primary' => (bool) $item->pivot?->is_primary || $item->id === $employee->work_location_id,
                ])->values(),
                'schedule' => [
                    'id' => $rule->schedule?->id,
                    'name' => $rule->schedule?->name,
                    'type' => $rule->schedule?->type?->value,
                    'is_working_day' => $rule->isWorkingDay,
                    'start_time' => $rule->start->format('H:i'),
                    'end_time' => $rule->end->format('H:i'),
                    'grace_minutes' => $rule->graceMinutes,
                    'break_minutes' => $rule->breakMinutes,
                    'daily_minutes' => $rule->dailyMinutes,
                    'punch_in_from' => $rule->punchInFrom?->format('H:i'),
                    'punch_in_to' => $rule->punchInTo?->format('H:i'),
                    'punch_out_from' => $rule->punchOutFrom?->format('H:i'),
                    'punch_out_to' => $rule->punchOutTo?->format('H:i'),
                    'can_check_in' => $rule->isWorkingDay && $rule->isWithinPunchInWindow($now),
                    'can_check_out' => $rule->punchOutTo === null || $now->lessThanOrEqualTo($rule->punchOutTo),
                    'late_after' => $rule->allowedCheckInUntil()->format('H:i'),
                ],
                'today_permissions' => app(\App\Services\Attendance\AttendancePermissionService::class)
                    ->approvedForDate($employee, $now)
                    ->map(fn ($permission) => [
                        'id' => $permission->id,
                        'type' => $permission->type?->display_name,
                        'from_time' => substr((string) $permission->from_time, 0, 5),
                        'to_time' => substr((string) $permission->to_time, 0, 5),
                        'minutes' => (int) $permission->minutes,
                    ])->values(),
                'server_time' => $now->toIso8601String(),
                'requires_geofence_checkout' => (bool) config('hr.attendance.require_geofence_checkout', true),
                'pending_missed_checkout' => $this->missedCheckoutPayload($employee),
            ],
        ]);
    }

    public function checkIn(CheckInRequest $request): JsonResponse
    {
        $employee = $this->employee($request);

        try {
            $record = $this->attendance->checkIn(
                $employee,
                $request->toPoint(),
                $request->integer('work_location_id') ?: null,
            );
        } catch (AttendanceException $e) {
            return response()->json(array_filter([
                'message' => $e->getMessage(),
                'reason' => $e->reason,
                'context' => $e->context,
                'pending_missed_checkout' => $e->reason === 'missing_previous_checkout'
                    ? $this->missedCheckoutPayload($employee)
                    : null,
            ], static fn ($value) => $value !== null), 422);
        }

        $this->notifyCheckIn($employee, $record);

        return response()->json([
            'message' => __('تم تسجيل الحضور بنجاح.'),
            'data' => $this->recordPayload($record),
        ], 201);
    }

    public function checkOut(CheckInRequest $request): JsonResponse
    {
        $employee = $this->employee($request);

        try {
            $record = $this->attendance->checkOut(
                $employee,
                $request->toPoint(),
                $request->integer('work_location_id') ?: null,
            );
        } catch (AttendanceException $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'reason' => $e->reason,
                'context' => $e->context,
            ], 422);
        }

        $this->notifyCheckOut($employee, $record);

        return response()->json([
            'message' => __('تم تسجيل الانصراف بنجاح.'),
            'data' => $this->recordPayload($record),
        ]);
    }

    public function missedCheckout(Request $request): JsonResponse
    {
        $employee = $this->employee($request);

        $data = $request->validate([
            'record_id' => ['nullable', 'integer'],
            'check_out_time' => ['required', 'date_format:H:i'],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'check_out_time.required' => __('حدّد وقت الانصراف.'),
            'check_out_time.date_format' => __('صيغة وقت الانصراف يجب أن تكون HH:MM.'),
            'reason.required' => __('اذكر سبب عدم تسجيل الانصراف.'),
            'reason.min' => __('اكتب سبباً واضحاً (5 أحرف على الأقل).'),
        ]);

        try {
            $claim = $this->missedCheckouts->submit(
                $employee,
                isset($data['record_id']) ? (int) $data['record_id'] : null,
                $data['check_out_time'],
                $data['reason'],
            );
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => __('تم إرسال طلب تسجيل الانصراف للمراجعة.'),
            'data' => [
                'id' => $claim->id,
                'record_id' => $claim->attendance_record_id,
                'work_date' => $claim->work_date->toDateString(),
                'claimed_check_out_at' => $claim->claimed_check_out_at?->toIso8601String(),
                'reason' => $claim->reason,
                'status' => $claim->status->value,
                'status_label' => $claim->status->getLabel(),
            ],
        ], 201);
    }

    public function index(Request $request): JsonResponse
    {
        $employee = $this->employee($request);
        $month = $request->string('month')->toString() ?: Carbon::now()->format('Y-m');

        $records = AttendanceRecord::query()
            ->where('employee_id', $employee->id)
            ->whereBetween('work_date', [
                Carbon::parse($month.'-01')->startOfMonth(),
                Carbon::parse($month.'-01')->endOfMonth(),
            ])
            ->orderByDesc('work_date')
            ->paginate(31);

        return response()->json([
            'data' => $records->getCollection()->map(fn (AttendanceRecord $r) => $this->recordPayload($r)),
            'meta' => [
                'current_page' => $records->currentPage(),
                'last_page' => $records->lastPage(),
                'total' => $records->total(),
            ],
        ]);
    }

    private function notifyCheckIn(Employee $employee, AttendanceRecord $record): void
    {
        $late = (int) $record->late_minutes;
        $body = __('تم تسجيل حضورك الساعة :time في :location.', [
            'time' => $record->check_in_at?->format('H:i') ?? now()->format('H:i'),
            'location' => $record->workLocation?->display_name ?? '—',
        ]);

        if ($late > 0) {
            $body .= ' '.trans_choice('{1}تأخرت دقيقة واحدة.|[2,*]تأخرت :count دقيقة.', $late, ['count' => $late]);
        }

        $this->notifications->send($employee, __('تسجيل حضور'), $body, 'attendance', [
            'action' => 'check_in',
            'record_id' => $record->id,
            'late_minutes' => (string) $late,
        ]);
    }

    private function notifyCheckOut(Employee $employee, AttendanceRecord $record): void
    {
        $hours = $record->worked_minutes !== null ? round($record->worked_minutes / 60, 1) : null;

        $body = __('تم تسجيل انصرافك الساعة :time.', [
            'time' => $record->check_out_at?->format('H:i') ?? now()->format('H:i'),
        ]);

        if ($hours !== null) {
            $body .= ' '.__('إجمالي اليوم :hours ساعة.', ['hours' => $hours]);
        }

        $this->notifications->send($employee, __('تسجيل انصراف'), $body, 'attendance', [
            'action' => 'check_out',
            'record_id' => $record->id,
            'worked_minutes' => (string) ($record->worked_minutes ?? ''),
        ]);
    }

    private function employee(Request $request): Employee
    {
        $employee = $request->user()?->employee;

        abort_if($employee === null, 404, 'لا يوجد ملف موظف مرتبط بهذا الحساب.');

        return $employee;
    }

    private function missedCheckoutPayload(Employee $employee): ?array
    {
        $record = $this->missedCheckouts->pendingRecord($employee);

        if ($record === null) {
            return null;
        }

        $claim = $record->missedCheckoutRequest;

        return [
            'record_id' => $record->id,
            'work_date' => $record->work_date->toDateString(),
            'check_in_at' => $record->check_in_at?->toIso8601String(),
            'scheduled_end_at' => $record->scheduled_end_at?->toIso8601String(),
            'request' => $claim ? [
                'id' => $claim->id,
                'status' => $claim->status->value,
                'status_label' => $claim->status->getLabel(),
                'claimed_check_out_at' => $claim->claimed_check_out_at?->toIso8601String(),
                'reason' => $claim->reason,
                'decision_note' => $claim->decision_note,
                'decided_at' => $claim->decided_at?->toIso8601String(),
            ] : null,
        ];
    }

    private function recordPayload(AttendanceRecord $record): array
    {
        return [
            'id' => $record->id,
            'work_date' => $record->work_date->toDateString(),
            'check_in_at' => $record->check_in_at?->toIso8601String(),
            'check_out_at' => $record->check_out_at?->toIso8601String(),
            'check_in_distance_m' => $record->check_in_distance_m,
            'check_out_distance_m' => $record->check_out_distance_m,
            'scheduled_start_at' => $record->scheduled_start_at?->toIso8601String(),
            'scheduled_end_at' => $record->scheduled_end_at?->toIso8601String(),
            'worked_minutes' => $record->worked_minutes,
            'late_minutes' => $record->late_minutes,
            'raw_late_minutes' => (int) ($record->raw_late_minutes ?? $record->late_minutes),
            'justified_minutes' => (int) $record->justified_minutes,
            'overtime_minutes' => $record->overtime_minutes,
            'early_leave_minutes' => $record->early_leave_minutes,
            'permission_minutes' => (int) $record->permission_minutes,
            'permission_justified_minutes' => (int) $record->permission_justified_minutes,
            'excused_early_minutes' => (int) $record->excused_early_minutes,
            'status' => $record->status->value,
            'status_label' => $record->status->getLabel(),
            'is_manual' => $record->is_manual,
            'notes' => $record->notes,
        ];
    }
}
