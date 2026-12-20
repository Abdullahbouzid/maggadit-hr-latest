<?php

namespace App\Services\Leave;

use App\Enums\LeaveRequestStatus;
use App\Enums\LeaveUnit;
use App\Exceptions\LeaveException;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\User;
use App\Services\Notifications\NotificationService;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class LeaveRequestService
{
    public function __construct(
        private readonly LeaveBalanceService $balances,
        private readonly HolidayService $holidays,
    ) {}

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

        $days = $this->countDays($employee, $type, $start, $end);
        $hours = $unit === LeaveUnit::Hours ? (float) ($data['hours'] ?? 0) : null;

        if ($unit !== LeaveUnit::Hours && $days <= 0) {
            throw new LeaveException('الفترة المحددة لا تحتوي على أيام عمل (عطلة رسمية أو راحة أسبوعية).');
        }

        if ($unit === LeaveUnit::Hours && ($hours === null || $hours <= 0)) {
            throw new LeaveException('عدد الساعات مطلوب لطلب إجازة بالساعات.');
        }

        $requestedMinutes = $unit === LeaveUnit::Hours
            ? $this->balances->minutesFor($employee, LeaveUnit::Hours, $hours)
            : $this->balances->minutesFor($employee, LeaveUnit::Days, $days);

        if ($type->deducts_balance) {
            $balance = $this->balances->ensureBalance($employee, $type, (int) $start->year);

            if ($balance->balance_minutes < $requestedMinutes) {
                throw new LeaveException('رصيد الإجازة غير كافٍ لتقديم الطلب.');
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

            $request->approvals()->create([
                'approver_id' => $employee->manager?->user_id,
                'level' => 1,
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

            if ($employee->manager?->user !== null) {
                $notifications->send(
                    $employee->manager->user,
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
            }

            return $request;
        });
    }

    public function approve(LeaveRequest $request, User $actor, ?string $notes = null): LeaveRequest
    {
        if ($request->status !== LeaveRequestStatus::Pending) {
            throw new LeaveException('لا يمكن اعتماد طلب ليس قيد الانتظار.');
        }

        return DB::transaction(function () use ($request, $actor, $notes): LeaveRequest {
            if ($request->leaveType->deducts_balance) {
                $this->balances->deductForRequest($request, $actor);
            }

            $request->forceFill([
                'status' => LeaveRequestStatus::Approved,
                'decided_at' => Carbon::now(),
                'decided_by' => $actor->id,
                'decision_notes' => $notes,
            ])->save();

            $request->approvals()->update([
                'approver_id' => $actor->id,
                'status' => 'approved',
                'notes' => $notes,
                'acted_at' => Carbon::now(),
            ]);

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

        $request->forceFill([
            'status' => LeaveRequestStatus::Rejected,
            'decided_at' => Carbon::now(),
            'decided_by' => $actor->id,
            'decision_notes' => $notes,
        ])->save();

        $request->approvals()->update([
            'approver_id' => $actor->id,
            'status' => 'rejected',
            'notes' => $notes,
            'acted_at' => Carbon::now(),
        ]);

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
