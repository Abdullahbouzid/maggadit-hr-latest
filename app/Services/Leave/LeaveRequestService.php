<?php

namespace App\Services\Leave;

use App\Enums\LeaveRequestStatus;
use App\Enums\LeaveUnit;
use App\Exceptions\LeaveException;
use App\Models\Employee;
use App\Models\LeaveApproval;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\User;
use App\Services\Notifications\NotificationService;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class LeaveRequestService
{
    public const LEVEL_MANAGER = 1;

    public const LEVEL_HR = 2;

    /** Roles that may give the final HR approval. */
    public const HR_ROLES = ['super_admin', 'admin', 'hr_manager'];

    public function __construct(
        private readonly LeaveBalanceService $balances,
        private readonly HolidayService $holidays,
    ) {}

    public function isHrApprover(User $user): bool
    {
        return $user->hasAnyRole(self::HR_ROLES);
    }

    /**
     * @param  array{leave_type_id: int, start_date: string, end_date: string, unit?: string, hours?: ?float, reason: string, attachment_path?: ?string}  $data
     */
    public function submit(Employee $employee, array $data): LeaveRequest
    {
        $type = LeaveType::query()->findOrFail($data['leave_type_id']);
        $unit = LeaveUnit::from($data['unit'] ?? LeaveUnit::Days->value);
        $start = Carbon::parse($data['start_date']);
        $end = Carbon::parse($data['end_date']);

        if ($end->lessThan($start)) {
            throw new LeaveException('تاريخ النهاية يجب أن يكون بعد تاريخ البداية.');
        }

        $this->assertNoOverlap($employee, $start, $end);

        $workingDays = $this->countDays($employee, $type, $start, $end);
        $hours = $unit === LeaveUnit::Hours ? (float) ($data['hours'] ?? 0) : null;

        if ($unit !== LeaveUnit::Hours && $workingDays <= 0) {
            throw new LeaveException('الفترة المحددة لا تحتوي على أيام عمل (عطلة رسمية أو راحة أسبوعية).');
        }

        if ($unit === LeaveUnit::Hours && ($hours === null || $hours <= 0)) {
            throw new LeaveException('عدد الساعات مطلوب لطلب إجازة بالساعات.');
        }

        $days = match ($unit) {
            LeaveUnit::Hours => 0.0,
            LeaveUnit::HalfDay => $workingDays * 0.5,
            default => $workingDays,
        };

        $requestedMinutes = match ($unit) {
            LeaveUnit::Hours => $this->balances->minutesFor($employee, LeaveUnit::Hours, (float) $hours),
            LeaveUnit::HalfDay => $this->balances->minutesFor($employee, LeaveUnit::HalfDay, $workingDays),
            default => $this->balances->minutesFor($employee, LeaveUnit::Days, $workingDays),
        };

        if ($type->deducts_balance) {
            $balance = $this->balances->ensureBalance($employee, $type, (int) $start->year);

            if ($balance->balance_minutes < $requestedMinutes) {
                $dailyHours = max((float) ($employee->daily_hours ?? 8), 1);

                throw new LeaveException(__('رصيد الإجازة غير كافٍ: المتاح :available يوم والمطلوب :requested يوم.', [
                    'available' => rtrim(rtrim(number_format($balance->balance_minutes / 60 / $dailyHours, 2), '0'), '.'),
                    'requested' => rtrim(rtrim(number_format($requestedMinutes / 60 / $dailyHours, 2), '0'), '.'),
                ]));
            }
        }

        return DB::transaction(function () use ($employee, $type, $start, $end, $unit, $days, $hours, $data): LeaveRequest {
            $request = LeaveRequest::query()->create([
                'employee_id' => $employee->id,
                'leave_type_id' => $type->id,
                'start_date' => $start,
                'end_date' => $end,
                'unit' => $unit,
                'days' => $days,
                'hours' => $hours,
                'reason' => $data['reason'],
                'attachment_path' => $data['attachment_path'] ?? null,
                'status' => LeaveRequestStatus::Pending,
                'submitted_at' => Carbon::now(),
            ]);

            $managerUser = $employee->manager?->user;
            if ($managerUser !== null && $managerUser->id === $employee->user_id) {
                $managerUser = null;
            }

            if ($managerUser !== null) {
                $request->approvals()->create([
                    'approver_id' => $managerUser->id,
                    'level' => self::LEVEL_MANAGER,
                    'status' => 'pending',
                ]);
            }

            $request->approvals()->create([
                'approver_id' => null,
                'level' => self::LEVEL_HR,
                'status' => 'pending',
            ]);

            $notifications = app(NotificationService::class);

            $notifications->send(
                $employee,
                __('تم استلام طلب الإجازة'),
                __('طلب :type من :start إلى :end قيد المراجعة.', [
                    'type' => $type->name_ar,
                    'start' => $start->format('Y-m-d'),
                    'end' => $end->format('Y-m-d'),
                ]),
                'leave_request',
                ['leave_request_id' => (string) $request->id, 'status' => 'pending'],
            );

            if ($managerUser !== null) {
                $notifications->send(
                    $managerUser,
                    __('طلب إجازة جديد بانتظار موافقتك'),
                    __(':employee طلب :type من :start إلى :end.', [
                        'employee' => $employee->full_name_ar,
                        'type' => $type->name_ar,
                        'start' => $start->format('Y-m-d'),
                        'end' => $end->format('Y-m-d'),
                    ]),
                    'leave_request',
                    ['leave_request_id' => (string) $request->id, 'status' => 'pending'],
                );
            } else {
                $this->notifyHrApprovers($request);
            }

            return $request;
        });
    }

    /**
     * Approve the next pending stage:
     *  - Direct manager (level 1): moves the request to the HR queue, no deduction yet.
     *  - HR (level 2, or any stage when acting as HR): final approval — the balance
     *    is re-validated and deducted inside the same transaction.
     */
    public function approve(LeaveRequest $request, User $actor, ?string $notes = null): LeaveRequest
    {
        if ($request->status !== LeaveRequestStatus::Pending) {
            throw new LeaveException('لا يمكن اعتماد طلب ليس قيد الانتظار.');
        }

        $request->loadMissing(['approvals', 'leaveType', 'employee']);

        /** @var LeaveApproval|null $pending */
        $pending = $request->approvals
            ->where('status', 'pending')
            ->sortBy('level')
            ->first();

        $isHr = $this->isHrApprover($actor);

        if ($pending !== null && $pending->level === self::LEVEL_MANAGER && ! $isHr) {
            return DB::transaction(function () use ($request, $pending, $actor, $notes): LeaveRequest {
                $pending->forceFill([
                    'approver_id' => $actor->id,
                    'status' => 'approved',
                    'notes' => $notes,
                    'acted_at' => Carbon::now(),
                ])->save();

                app(NotificationService::class)->send(
                    $request->employee,
                    __('وافق المدير المباشر على طلب إجازتك'),
                    __('طلب :type من :start إلى :end بانتظار اعتماد الموارد البشرية.', [
                        'type' => $request->leaveType?->name_ar ?? '—',
                        'start' => $request->start_date?->format('Y-m-d'),
                        'end' => $request->end_date?->format('Y-m-d'),
                    ]),
                    'leave_request',
                    ['leave_request_id' => (string) $request->id, 'status' => 'pending'],
                );

                $this->notifyHrApprovers($request);

                return $request->refresh()->load(['leaveType', 'approvals']);
            });
        }

        if ($pending !== null && $pending->level === self::LEVEL_HR && ! $isHr) {
            throw new LeaveException('اعتماد الطلب النهائي متاح للموارد البشرية فقط.');
        }

        return DB::transaction(function () use ($request, $actor, $notes): LeaveRequest {
            if ($request->leaveType?->deducts_balance) {
                $this->balances->deductForRequest($request, $actor);
            }

            foreach ($request->approvals()->where('status', 'pending')->get() as $approval) {
                $approval->forceFill([
                    'approver_id' => $actor->id,
                    'status' => 'approved',
                    'notes' => $approval->notes ?? $notes,
                    'acted_at' => Carbon::now(),
                ])->save();
            }

            $request->forceFill([
                'status' => LeaveRequestStatus::Approved,
                'decided_at' => Carbon::now(),
                'decided_by' => $actor->id,
                'decision_notes' => $notes,
            ])->save();

            app(NotificationService::class)->send(
                $request->employee,
                __('تم اعتماد طلب إجازتك'),
                __('تم اعتماد :type من :start إلى :end.', [
                    'type' => $request->leaveType?->name_ar ?? '—',
                    'start' => $request->start_date?->format('Y-m-d'),
                    'end' => $request->end_date?->format('Y-m-d'),
                ]),
                'leave_request',
                ['leave_request_id' => (string) $request->id, 'status' => 'approved'],
            );

            return $request->refresh();
        });
    }

    public function reject(LeaveRequest $request, User $actor, ?string $notes = null): LeaveRequest
    {
        if ($request->status !== LeaveRequestStatus::Pending) {
            throw new LeaveException('لا يمكن رفض طلب ليس قيد الانتظار.');
        }

        return DB::transaction(function () use ($request, $actor, $notes): LeaveRequest {
            foreach ($request->approvals()->where('status', 'pending')->get() as $approval) {
                $approval->forceFill([
                    'approver_id' => $actor->id,
                    'status' => 'rejected',
                    'notes' => $notes,
                    'acted_at' => Carbon::now(),
                ])->save();
            }

            $request->forceFill([
                'status' => LeaveRequestStatus::Rejected,
                'decided_at' => Carbon::now(),
                'decided_by' => $actor->id,
                'decision_notes' => $notes,
            ])->save();

            app(NotificationService::class)->send(
                $request->employee,
                __('تم رفض طلب إجازتك'),
                __('تم رفض طلب :type. :reason', [
                    'type' => $request->leaveType?->name_ar ?? '—',
                    'reason' => $notes ?: __('راجع الموارد البشرية للتفاصيل.'),
                ]),
                'leave_request',
                ['leave_request_id' => (string) $request->id, 'status' => 'rejected'],
            );

            return $request->refresh();
        });
    }

    public function cancel(LeaveRequest $request, ?User $actor = null): LeaveRequest
    {
        if ($request->status === LeaveRequestStatus::Cancelled) {
            throw new LeaveException('الطلب ملغي مسبقاً.');
        }

        DB::transaction(function () use ($request, $actor): void {
            if ($request->status === LeaveRequestStatus::Approved) {
                $this->balances->restoreForRequest($request, $actor);
            }

            foreach ($request->approvals()->where('status', 'pending')->get() as $approval) {
                $approval->forceFill([
                    'approver_id' => $actor?->id,
                    'status' => 'cancelled',
                    'acted_at' => Carbon::now(),
                ])->save();
            }

            $request->forceFill([
                'status' => LeaveRequestStatus::Cancelled,
                'decided_at' => Carbon::now(),
                'decided_by' => $actor?->id,
            ])->save();
        });

        return $request->refresh();
    }

    public function countDays(Employee $employee, LeaveType $type, CarbonInterface $start, CarbonInterface $end): float
    {
        $workingDays = $employee->workSchedule?->working_days ?? config('hr.attendance.default_work_days', [0, 1, 2, 3, 4]);
        $days = 0.0;
        $cursor = Carbon::parse($start->toDateString());
        $last = Carbon::parse($end->toDateString());

        while ($cursor->lessThanOrEqualTo($last)) {
            $isWeekend = ! in_array($cursor->dayOfWeek, $workingDays, true);
            $isHoliday = ! $type->counts_holidays && $this->holidays->isHoliday($cursor, $employee->work_location_id);

            if (($type->counts_weekends || ! $isWeekend) && ! $isHoliday) {
                $days += 1;
            }

            $cursor->addDay();
        }

        return $days;
    }

    private function notifyHrApprovers(LeaveRequest $request): void
    {
        $request->loadMissing(['employee', 'leaveType']);

        $approvers = User::query()
            ->where('is_active', true)
            ->whereHas('roles', fn ($query) => $query->whereIn('name', self::HR_ROLES))
            ->get();

        if ($approvers->isEmpty()) {
            return;
        }

        $notifications = app(NotificationService::class);

        foreach ($approvers as $approver) {
            $notifications->send(
                $approver,
                __('طلب إجازة بانتظار اعتماد الموارد البشرية'),
                __(':employee — :type من :start إلى :end.', [
                    'employee' => $request->employee?->full_name_ar ?? '—',
                    'type' => $request->leaveType?->name_ar ?? '—',
                    'start' => $request->start_date?->format('Y-m-d'),
                    'end' => $request->end_date?->format('Y-m-d'),
                ]),
                'leave_request',
                ['leave_request_id' => (string) $request->id, 'status' => 'pending'],
            );
        }
    }

    private function assertNoOverlap(Employee $employee, CarbonInterface $start, CarbonInterface $end): void
    {
        $overlap = LeaveRequest::query()
            ->where('employee_id', $employee->id)
            ->whereIn('status', [LeaveRequestStatus::Pending, LeaveRequestStatus::Approved])
            ->overlapping($start->toDateString(), $end->toDateString())
            ->exists();

        if ($overlap) {
            throw new LeaveException('يوجد طلب إجازة متداخل مع الفترة المطلوبة.');
        }
    }
}
