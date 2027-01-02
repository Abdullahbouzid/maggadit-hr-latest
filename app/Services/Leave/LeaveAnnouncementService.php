<?php

namespace App\Services\Leave;

use App\Enums\AttendanceStatus;
use App\Enums\LeaveTransactionType;
use App\Enums\LeaveUnit;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\LeaveAnnouncement;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Notifications\NotificationService;
use App\Services\Schedule\WorkScheduleResolver;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

class LeaveAnnouncementService
{
    public function __construct(
        private readonly WorkScheduleResolver $schedules,
        private readonly LeaveBalanceService $balances,
    ) {}

    /**
     * @return Collection<int, Employee>
     */
    public function targetEmployees(LeaveAnnouncement $announcement): Collection
    {
        $query = Employee::query()->active();

        if ($announcement->target_type === LeaveAnnouncement::TARGET_DEPARTMENTS) {
            $query->whereIn('department_id', $announcement->departments()->pluck('departments.id'));
        } elseif ($announcement->target_type === LeaveAnnouncement::TARGET_EMPLOYEES) {
            $query->whereIn('id', $announcement->employees()->pluck('employees.id'));
        }

        return $query->get();
    }

    /**
     * Materialise the announcement: write attendance rows, deduct balances and notify.
     *
     * @return array{created: int, skipped: int, employees: int, deductions: int}
     */
    public function apply(LeaveAnnouncement $announcement, ?User $actor = null): array
    {
        return DB::transaction(function () use ($announcement, $actor): array {
            $employees = $this->targetEmployees($announcement);
            $dates = $this->dates($announcement);
            $status = $announcement->as_holiday ? AttendanceStatus::Holiday : AttendanceStatus::Leave;

            $created = 0;
            $skipped = 0;
            $deductions = 0;

            foreach ($employees as $employee) {
                foreach ($dates as $date) {
                    $rule = $this->schedules->for($employee, $date);

                    if (! $rule->isWorkingDay) {
                        continue;
                    }

                    $exists = AttendanceRecord::query()
                        ->where('employee_id', $employee->id)
                        ->whereDate('work_date', $date)
                        ->exists();

                    if ($exists) {
                        $skipped++;

                        continue;
                    }

                    AttendanceRecord::query()->create([
                        'employee_id' => $employee->id,
                        'work_location_id' => $employee->work_location_id,
                        'leave_announcement_id' => $announcement->id,
                        'work_date' => $date->toDateString(),
                        'scheduled_start_at' => $rule->start,
                        'scheduled_end_at' => $rule->end,
                        'status' => $status,
                        'notes' => $announcement->title,
                    ]);

                    $created++;
                }

                if ($announcement->deducts_balance && $announcement->leave_type_id !== null && $this->deduct($announcement, $employee, $actor)) {
                    $deductions++;
                }
            }

            $announcement->forceFill([
                'applied_at' => now(),
                'records_count' => $created,
            ])->save();

            $notified = $this->notifyTargets($announcement);

            AuditLogger::log(
                'leave-announcements.applied',
                __('تطبيق إعلان إجازة: :title', ['title' => $announcement->title_ar]),
                $announcement,
                ['created' => $created, 'skipped' => $skipped, 'employees' => $employees->count()],
            );

            return [
                'created' => $created,
                'skipped' => $skipped,
                'employees' => $employees->count(),
                'deductions' => $deductions,
                'notified' => $notified,
            ];
        });
    }

    /**
     * Push the announcement to every targeted employee once (in-app row +
     * external FCM notification with sound). Repeated calls are no-ops.
     */
    public function notifyTargets(LeaveAnnouncement $announcement): int
    {
        if (! $announcement->notify_employees || $announcement->notified_at !== null) {
            return 0;
        }

        $notifications = app(NotificationService::class);
        $sent = 0;

        foreach ($this->targetEmployees($announcement) as $employee) {
            if ($employee->user_id === null) {
                continue;
            }

            $notifications->send(
                $employee,
                $announcement->title,
                $announcement->body
                    ?: __('من :start إلى :end · :days يوم', [
                        'start' => $announcement->start_date->format('Y-m-d'),
                        'end' => $announcement->end_date->format('Y-m-d'),
                        'days' => $announcement->daysCount(),
                    ]),
                'announcement',
                [
                    'announcement_id' => (string) $announcement->id,
                    'start_date' => $announcement->start_date->toDateString(),
                    'end_date' => $announcement->end_date->toDateString(),
                ],
            );

            $sent++;
        }

        $announcement->forceFill(['notified_at' => now()])->save();

        return $sent;
    }

    /**
     * Remove the attendance rows this announcement generated. Balance ledger entries stay.
     */
    public function revert(LeaveAnnouncement $announcement): int
    {
        $deleted = $announcement->attendanceRecords()->delete();

        $announcement->forceFill(['applied_at' => null, 'records_count' => 0])->save();

        AuditLogger::log(
            'leave-announcements.reverted',
            __('إلغاء تطبيق إعلان إجازة: :title', ['title' => $announcement->title_ar]),
            $announcement,
            ['deleted' => $deleted],
        );

        return $deleted;
    }

    /**
     * @return Collection<int, Carbon>
     */
    private function dates(LeaveAnnouncement $announcement): Collection
    {
        $dates = collect();
        $cursor = $announcement->start_date->copy();
        $last = $announcement->end_date->copy();

        while ($cursor->lessThanOrEqualTo($last)) {
            $dates->push($cursor->copy());
            $cursor->addDay();
        }

        return $dates;
    }

    private function deduct(LeaveAnnouncement $announcement, Employee $employee, ?User $actor): bool
    {
        try {
            $this->balances->charge(
                $employee,
                $announcement->leaveType,
                LeaveTransactionType::Deduct,
                $announcement->daysCount(),
                LeaveUnit::Days,
                __('إعلان إجازة: :title', ['title' => $announcement->title]),
                $actor,
            );

            return true;
        } catch (Throwable) {
            // A missing or insufficient balance must not block the rest of the announcement.
            return false;
        }
    }

}
