<?php

namespace App\Services\Attendance;

use App\Enums\MissedCheckoutStatus;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\MissedCheckoutRequest;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Notifications\NotificationService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Employees who forget to punch out report the time they actually left; an
 * approver confirms that time and the attendance record is completed from it.
 */
class MissedCheckoutService
{
    public function __construct(
        private readonly AttendanceService $attendance,
        private readonly NotificationService $notifications,
    ) {}

    public function lookbackDays(): int
    {
        return (int) config('hr.attendance.missed_checkout_lookback_days', 14);
    }

    /**
     * The most recent previous-day record left without a check-out. Approved
     * claims write the check-out time, so resolved records drop out of the query.
     */
    public function pendingRecord(Employee $employee): ?AttendanceRecord
    {
        return AttendanceRecord::query()
            ->with('missedCheckoutRequest')
            ->where('employee_id', $employee->id)
            ->whereNotNull('check_in_at')
            ->whereNull('check_out_at')
            ->whereDate('work_date', '<', Carbon::today()->toDateString())
            ->whereDate('work_date', '>=', Carbon::today()->subDays($this->lookbackDays())->toDateString())
            ->orderByDesc('work_date')
            ->first();
    }

    public function submit(Employee $employee, ?int $recordId, string $time, string $reason): MissedCheckoutRequest
    {
        $record = $recordId !== null
            ? AttendanceRecord::query()->where('employee_id', $employee->id)->find($recordId)
            : $this->pendingRecord($employee);

        if ($record === null) {
            throw new \InvalidArgumentException(__('لا يوجد سجل حضور بدون انصراف مسجّل لهذا الحساب.'));
        }

        if ($record->check_in_at === null) {
            throw new \InvalidArgumentException(__('لا يمكن تحديد وقت الانصراف دون تسجيل حضور.'));
        }

        if ($record->check_out_at !== null) {
            throw new \InvalidArgumentException(__('تم تسجيل الانصراف لهذا اليوم مسبقاً.'));
        }

        if ($record->work_date->toDateString() >= Carbon::today()->toDateString()) {
            throw new \InvalidArgumentException(__('يمكن الإبلاغ عن انصراف منسي لأيام الدوام السابقة فقط.'));
        }

        $claimedAt = $this->resolveClaimTime($record, $time);
        $existing = $record->missedCheckoutRequest()->first();

        if ($existing?->status === MissedCheckoutStatus::Approved) {
            throw new \InvalidArgumentException(__('تم اعتماد وقت الانصراف لهذا اليوم مسبقاً.'));
        }

        if ($existing?->status === MissedCheckoutStatus::Pending) {
            throw new \InvalidArgumentException(__('يوجد طلب قيد المراجعة لنفس اليوم.'));
        }

        return DB::transaction(function () use ($employee, $record, $claimedAt, $reason, $existing): MissedCheckoutRequest {
            $attributes = [
                'employee_id' => $employee->id,
                'work_date' => $record->work_date->toDateString(),
                'claimed_check_out_at' => $claimedAt,
                'reason' => $reason,
                'status' => MissedCheckoutStatus::Pending,
                'decided_by' => null,
                'decided_at' => null,
                'approved_check_out_at' => null,
                'decision_note' => null,
            ];

            if ($existing !== null) {
                $existing->fill($attributes)->save();
                $request = $existing;
            } else {
                $request = MissedCheckoutRequest::query()->create([
                    'attendance_record_id' => $record->id,
                    ...$attributes,
                ]);
            }

            $record->adjustments()->create([
                'employee_id' => $employee->id,
                'adjusted_by' => null,
                'before' => ['check_out_at' => null],
                'after' => ['claimed_check_out_at' => $claimedAt->toDateTimeString(), 'status' => 'pending'],
                'reason' => __('طلب تسجيل انصراف منسي: :reason', ['reason' => $reason]),
            ]);

            AuditLogger::log(
                'attendance.missed_checkout.submitted',
                __('إرسال طلب تسجيل انصراف منسي للموظف ').$employee->full_name_ar,
                $request,
                ['work_date' => $record->work_date->toDateString(), 'claimed_check_out_at' => $claimedAt->toIso8601String()],
            );

            $this->notifyApprovers($employee, $request);

            return $request->refresh();
        });
    }

    public function approve(MissedCheckoutRequest $request, User $actor, ?string $note = null, ?string $time = null): MissedCheckoutRequest
    {
        if (! $request->isPending()) {
            throw new \InvalidArgumentException(__('تمت معالجة هذا الطلب مسبقاً.'));
        }

        $record = $request->record;

        if ($record === null) {
            throw new \InvalidArgumentException(__('سجل الحضور غير موجود.'));
        }

        $checkOutAt = $time !== null
            ? $this->resolveClaimTime($record, $time)
            : $request->claimed_check_out_at->copy();

        $reason = trim((string) $note) !== '' ? trim((string) $note) : $request->reason;

        $record = $this->attendance->applyApprovedCheckout($record, $checkOutAt, $reason, $actor);

        $request->forceFill([
            'status' => MissedCheckoutStatus::Approved,
            'decided_by' => $actor->id,
            'decided_at' => Carbon::now(),
            'approved_check_out_at' => $record->check_out_at,
            'decision_note' => $note !== null && trim($note) !== '' ? trim($note) : null,
        ])->save();

        $this->notifications->send(
            $request->employee,
            __('اعتماد وقت الانصراف'),
            __('تم اعتماد وقت انصرافك بتاريخ :date الساعة :time. ساعات العمل المحتسبة: :hours ساعة.', [
                'date' => $record->work_date->toDateString(),
                'time' => $record->check_out_at?->format('H:i') ?? '—',
                'hours' => round(($record->worked_minutes ?? 0) / 60, 1),
            ]),
            'attendance',
            ['action' => 'missed_checkout_approved', 'record_id' => (string) $record->id],
        );

        return $request->refresh();
    }

    public function reject(MissedCheckoutRequest $request, User $actor, string $note): MissedCheckoutRequest
    {
        if (! $request->isPending()) {
            throw new \InvalidArgumentException(__('تمت معالجة هذا الطلب مسبقاً.'));
        }

        $request->forceFill([
            'status' => MissedCheckoutStatus::Rejected,
            'decided_by' => $actor->id,
            'decided_at' => Carbon::now(),
            'decision_note' => $note,
        ])->save();

        AuditLogger::log(
            'attendance.missed_checkout.rejected',
            __('رفض طلب تسجيل انصراف منسي للموظف ').($request->employee?->full_name_ar ?? ''),
            $request,
            ['reason' => $note],
        );

        $this->notifications->send(
            $request->employee,
            __('رفض طلب تصحيح الانصراف'),
            __('تم رفض طلب تسجيل انصرافك بتاريخ :date. السبب: :reason', [
                'date' => $request->work_date->toDateString(),
                'reason' => $note,
            ]),
            'attendance',
            ['action' => 'missed_checkout_rejected', 'record_id' => (string) $request->attendance_record_id],
        );

        return $request->refresh();
    }

    /**
     * Turn the reported clock time into a full timestamp. A time earlier than
     * the check-in belongs to the next calendar day (night shifts).
     */
    public function resolveClaimTime(AttendanceRecord $record, string $time): Carbon
    {
        $candidate = Carbon::parse($record->work_date->toDateString().' '.$time);

        if ($record->check_in_at !== null && $candidate->lessThanOrEqualTo($record->check_in_at)) {
            $candidate->addDay();
        }

        if ($candidate->greaterThan(Carbon::now())) {
            throw new \InvalidArgumentException(__('وقت الانصراف لا يمكن أن يكون في المستقبل.'));
        }

        if ($record->check_in_at !== null && $candidate->greaterThan($record->check_in_at->copy()->addHours(24))) {
            throw new \InvalidArgumentException(__('وقت الانصراف بعيد جداً عن وقت الحضور المسجّل.'));
        }

        return $candidate;
    }

    private function notifyApprovers(Employee $employee, MissedCheckoutRequest $request): void
    {
        $recipients = collect([
            $employee->manager?->user,
            $employee->workLocation?->manager?->user,
        ])->filter();

        if ($recipients->isEmpty()) {
            $recipients = User::query()->permission('attendance.approve-checkout')->limit(3)->get();
        }

        foreach ($recipients->unique('id') as $recipient) {
            if ($recipient->id === $employee->user_id) {
                continue;
            }

            $this->notifications->send(
                $recipient,
                __('طلب تسجيل انصراف منسي'),
                __('أرسل :name طلباً لتسجيل وقت انصرافه بتاريخ :date الساعة :time.',
                    [
                        'name' => $employee->full_name_ar,
                        'date' => $request->work_date->toDateString(),
                        'time' => $request->claimed_check_out_at->format('H:i'),
                    ]),
                'attendance',
                ['action' => 'missed_checkout_submitted', 'request_id' => (string) $request->id],
            );
        }
    }
}
