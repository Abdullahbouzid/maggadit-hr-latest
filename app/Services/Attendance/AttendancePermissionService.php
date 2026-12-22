<?php

namespace App\Services\Attendance;

use App\Enums\AttendanceStatus;
use App\Enums\PermissionStatus;
use App\Models\AttendancePermission;
use App\Models\AttendancePermissionType;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Schedule\WorkScheduleResolver;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AttendancePermissionService
{
    public function __construct(private readonly WorkScheduleResolver $schedules) {}

    /**
     * Minutes covered by a permission window; overnight windows roll into the next day.
     */
    public function minutesBetween(string $from, string $to): int
    {
        $from = Carbon::parse('2000-01-01 '.substr($from, 0, 5));
        $to = Carbon::parse('2000-01-01 '.substr($to, 0, 5));

        if ($to->lessThanOrEqualTo($from)) {
            $to->addDay();
        }

        return (int) $from->diffInMinutes($to);
    }

    /**
     * @param  array{attendance_permission_type_id: int|string, work_date: string, from_time: string, to_time: string, reason?: ?string, attachment_path?: ?string}  $data
     */
    public function create(Employee $employee, array $data, ?User $actor = null): AttendancePermission
    {
        $type = AttendancePermissionType::query()->findOrFail($data['attendance_permission_type_id']);
        $minutes = $this->minutesBetween($data['from_time'], $data['to_time']);

        $this->assertValidRequest($employee, $type, $data['work_date'], $data['from_time'], $data['to_time'], $minutes);

        $status = $type->requires_approval
            ? PermissionStatus::Pending
            : PermissionStatus::Approved;

        $permission = DB::transaction(function () use ($employee, $type, $data, $minutes, $status, $actor): AttendancePermission {
            return AttendancePermission::query()->create([
                'employee_id' => $employee->id,
                'attendance_permission_type_id' => $type->id,
                'work_date' => $data['work_date'],
                'from_time' => $data['from_time'],
                'to_time' => $data['to_time'],
                'minutes' => $minutes,
                'reason' => $data['reason'] ?? null,
                'attachment_path' => $data['attachment_path'] ?? null,
                'status' => $status,
                'decided_by' => $status === PermissionStatus::Approved ? $actor?->id : null,
                'decided_at' => $status === PermissionStatus::Approved ? Carbon::now() : null,
                'created_by' => $actor?->id,
            ]);
        });

        if ($status === PermissionStatus::Approved) {
            $this->syncDate($employee, $permission->work_date);
        }

        AuditLogger::log(
            'attendance-permission.created',
            __('إنشاء إذن: ').$type->name_ar.' — '.$employee->full_name_ar,
            $permission,
        );

        return $permission->refresh();
    }

    public function approve(AttendancePermission $permission, User $actor, ?string $note = null): AttendancePermission
    {
        if (! $permission->isPending()) {
            throw ValidationException::withMessages([
                'permission' => __('لا يمكن اعتماد طلب تمت معالجته مسبقاً.'),
            ]);
        }

        $permission = DB::transaction(function () use ($permission, $actor, $note): AttendancePermission {
            $permission->forceFill([
                'status' => PermissionStatus::Approved,
                'decided_by' => $actor->id,
                'decided_at' => Carbon::now(),
                'decision_note' => $note,
            ])->save();

            return $permission;
        });

        $this->syncDate($permission->employee, $permission->work_date);

        AuditLogger::log(
            'attendance-permission.approved',
            __('اعتماد إذن: ').$permission->type->name_ar.' — '.$permission->employee->full_name_ar,
            $permission,
        );

        return $permission->refresh();
    }

    public function reject(AttendancePermission $permission, User $actor, string $note): AttendancePermission
    {
        if (! $permission->isPending()) {
            throw ValidationException::withMessages([
                'permission' => __('لا يمكن رفض طلب تمت معالجته مسبقاً.'),
            ]);
        }

        $permission->forceFill([
            'status' => PermissionStatus::Rejected,
            'decided_by' => $actor->id,
            'decided_at' => Carbon::now(),
            'decision_note' => $note,
        ])->save();

        AuditLogger::log(
            'attendance-permission.rejected',
            __('رفض إذن: ').$permission->type->name_ar.' — '.$permission->employee->full_name_ar,
            $permission,
        );

        return $permission->refresh();
    }

    public function cancel(AttendancePermission $permission, ?User $actor = null): AttendancePermission
    {
        if ($permission->status === PermissionStatus::Cancelled) {
            return $permission;
        }

        $wasApproved = $permission->isApproved();

        $permission->forceFill([
            'status' => PermissionStatus::Cancelled,
            'decided_by' => $actor?->id ?? $permission->decided_by,
            'decided_at' => Carbon::now(),
        ])->save();

        if ($wasApproved) {
            $this->syncDate($permission->employee, $permission->work_date);
        }

        return $permission->refresh();
    }

    /**
     * Approved permissions of one employee on one date.
     *
     * @return Collection<int, AttendancePermission>
     */
    public function approvedForDate(Employee $employee, CarbonInterface $date): Collection
    {
        return AttendancePermission::query()
            ->with('type')
            ->where('employee_id', $employee->id)
            ->whereDate('work_date', $date->toDateString())
            ->where('status', PermissionStatus::Approved->value)
            ->orderBy('from_time')
            ->get();
    }

    /**
     * Recompute late/early-leave minutes from approved permissions and persist the record.
     */
    public function syncDate(Employee $employee, CarbonInterface $date): ?AttendanceRecord
    {
        $record = AttendanceRecord::query()
            ->where('employee_id', $employee->id)
            ->whereDate('work_date', $date->toDateString())
            ->first();

        if ($record === null) {
            return null;
        }

        return DB::transaction(function () use ($record): AttendanceRecord {
            $before = [
                'late_minutes' => $record->late_minutes,
                'early_leave_minutes' => $record->early_leave_minutes,
                'permission_minutes' => $record->permission_minutes,
            ];

            $this->syncRecord($record);
            $record->save();

            AttendancePermission::query()
                ->where('employee_id', $record->employee_id)
                ->whereDate('work_date', $record->work_date)
                ->where('status', PermissionStatus::Approved->value)
                ->update(['attendance_record_id' => $record->id]);

            $after = [
                'late_minutes' => $record->late_minutes,
                'early_leave_minutes' => $record->early_leave_minutes,
                'permission_minutes' => $record->permission_minutes,
            ];

            if ($before !== $after) {
                $record->adjustments()->create([
                    'employee_id' => $record->employee_id,
                    'adjusted_by' => null,
                    'before' => $before,
                    'after' => $after,
                    'reason' => __('إعادة احتساب التأخير والخروج المبكر بعد اعتماد إذن.'),
                ]);
            }

            return $record->refresh();
        });
    }

    /**
     * Mutates the record in memory: permission minutes excuse late arrival and early leave.
     */
    public function syncRecord(AttendanceRecord $record): void
    {
        $employee = $record->employee;

        if ($employee === null) {
            return;
        }

        $approved = $this->approvedForDate($employee, $record->work_date);

        if ($approved->isEmpty()) {
            $record->permission_minutes = 0;
            $record->permission_justified_minutes = 0;
            $record->excused_early_minutes = 0;

            return;
        }

        $rule = $this->schedules->for($employee, $record->work_date);
        $start = $record->scheduled_start_at ?? $rule->start;
        $end = ($record->scheduled_end_at ?? $rule->end)->copy();

        if ($end->lessThanOrEqualTo($start)) {
            $end->addDay();
        }

        $checkIn = $record->check_in_at;
        $checkOut = $record->check_out_at;

        $lateExcused = 0;
        $earlyExcused = 0;
        $totalPermitMinutes = 0;

        foreach ($approved as $permission) {
            [$from, $to] = $permission->window();

            $lateOverlap = $checkIn !== null
                ? $this->overlap($from, $to, $start, $checkIn->lessThan($end) ? $checkIn : $end)
                : 0;

            $earlyOverlap = $checkOut !== null
                ? $this->overlap($from, $to, $checkOut->greaterThan($start) ? $checkOut : $start, $end)
                : 0;

            $lateExcused += $lateOverlap;
            $earlyExcused += $earlyOverlap;
            $totalPermitMinutes += (int) $permission->minutes;
        }

        $rawLate = (int) ($record->raw_late_minutes ?? $record->late_minutes ?? 0);
        $rawEarly = (int) ($record->raw_early_leave_minutes ?? $record->early_leave_minutes ?? 0);
        $manualJustified = (int) ($record->justified_minutes ?? 0);

        // A permit can never excuse more minutes than the employee was actually late/early.
        $lateExcused = min($lateExcused, $rawLate);
        $earlyExcused = min($earlyExcused, $rawEarly);

        $record->permission_justified_minutes = $lateExcused;
        $record->late_minutes = max(0, $rawLate - $manualJustified - $lateExcused);

        $record->excused_early_minutes = $earlyExcused;
        $record->early_leave_minutes = max(0, $rawEarly - $earlyExcused);
        $record->permission_minutes = $lateExcused + $earlyExcused
            + max(0, $totalPermitMinutes - $lateExcused - $earlyExcused);

        if ($record->status === AttendanceStatus::Late && $record->late_minutes === 0) {
            $record->status = AttendanceStatus::Present;
        }
    }

    private function overlap(CarbonInterface $from, CarbonInterface $to, CarbonInterface $rangeStart, CarbonInterface $rangeEnd): int
    {
        $start = $from->greaterThan($rangeStart) ? $from : $rangeStart;
        $end = $to->lessThan($rangeEnd) ? $to : $rangeEnd;

        return $end->greaterThan($start) ? (int) $start->diffInMinutes($end) : 0;
    }

    private function assertValidRequest(Employee $employee, AttendancePermissionType $type, string $date, string $from, string $to, int $minutes): void
    {
        if (! $type->is_active) {
            throw ValidationException::withMessages([
                'attendance_permission_type_id' => __('نوع الإذن غير مفعّل.'),
            ]);
        }

        if ($minutes <= 0) {
            throw ValidationException::withMessages([
                'to_time' => __('وقت النهاية يجب أن يكون بعد وقت البداية.'),
            ]);
        }

        if ($type->max_minutes_per_request !== null && $minutes > $type->max_minutes_per_request) {
            throw ValidationException::withMessages([
                'to_time' => __('الحد الأقصى لهذا الإذن :max دقيقة.', ['max' => $type->max_minutes_per_request]),
            ]);
        }

        $day = Carbon::parse($date);
        $windowStart = Carbon::parse($date.' '.substr($from, 0, 5));
        $windowEnd = Carbon::parse($date.' '.substr($to, 0, 5));

        if ($windowEnd->lessThanOrEqualTo($windowStart)) {
            $windowEnd->addDay();
        }

        $overlaps = AttendancePermission::query()
            ->where('employee_id', $employee->id)
            ->whereDate('work_date', $day->toDateString())
            ->whereIn('status', [PermissionStatus::Pending->value, PermissionStatus::Approved->value])
            ->get()
            ->contains(function (AttendancePermission $existing) use ($windowStart, $windowEnd): bool {
                [$existingFrom, $existingTo] = $existing->window();

                return $existingFrom->lessThan($windowEnd) && $existingTo->greaterThan($windowStart);
            });

        if ($overlaps) {
            throw ValidationException::withMessages([
                'from_time' => __('يوجد إذن آخر في نفس الفترة لهذا الموظف.'),
            ]);
        }

        if ($type->max_per_month !== null) {
            $count = AttendancePermission::query()
                ->where('employee_id', $employee->id)
                ->where('attendance_permission_type_id', $type->id)
                ->whereYear('work_date', $day->year)
                ->whereMonth('work_date', $day->month)
                ->whereIn('status', [PermissionStatus::Pending->value, PermissionStatus::Approved->value])
                ->count();

            if ($count >= $type->max_per_month) {
                throw ValidationException::withMessages([
                    'work_date' => __('تم الوصول للحد الشهري لهذا النوع (:max).', ['max' => $type->max_per_month]),
                ]);
            }
        }
    }
}
