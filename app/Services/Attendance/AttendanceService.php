<?php

namespace App\Services\Attendance;

use App\DTOs\GeoPoint;
use App\DTOs\ScheduleRule;
use App\Enums\AttendanceStatus;
use App\Exceptions\AttendanceException;
use App\Models\AttendanceEvent;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\OfficialHoliday;
use App\Models\User;
use App\Models\WorkLocation;
use App\Services\Audit\AuditLogger;
use App\Services\Notifications\NotificationService;
use App\Services\Schedule\WorkScheduleResolver;
use App\Support\Geo;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AttendanceService
{
    public function __construct(
        private readonly WorkScheduleResolver $schedules,
        private readonly NotificationService $notifications,
    ) {}

    public function checkIn(Employee $employee, GeoPoint $point, ?int $preferredLocationId = null): AttendanceRecord
    {
        [$location, $distance] = $this->resolveLocation($employee, $point, 'check_in', $preferredLocationId);

        $now = Carbon::now();
        $today = $now->toDateString();
        $rule = $this->schedules->for($employee, $now);

        $this->assertPunchInAllowed($employee, $rule, $now, $point, $distance, $location);

        $open = $this->openRecord($employee);

        if ($open !== null) {
            // A punch left open on a previous day is a forgotten check-out, not a
            // duplicate punch: the employee is told to report the time they left.
            if ($open->work_date->toDateString() < $today) {
                $this->logEvent($employee, null, 'check_in', $point, $distance, 'rejected', 'missing_previous_checkout', $open, $location);

                throw AttendanceException::missingPreviousCheckout($open);
            }

            $this->logEvent($employee, null, 'check_in', $point, $distance, 'rejected', 'already_checked_in', $open, $location);

            throw AttendanceException::alreadyCheckedIn();
        }

        $existing = AttendanceRecord::query()
            ->where('employee_id', $employee->id)
            ->whereDate('work_date', $today)
            ->first();

        // An auto-generated absence is only a placeholder: a real punch turns it into attendance.
        $replaceable = $existing !== null && $this->isAutoAbsence($existing);

        if ($existing !== null && ! $replaceable) {
            $this->logEvent($employee, $existing, 'check_in', $point, $distance, 'rejected', 'already_checked_out', $existing, $location);

            throw AttendanceException::alreadyCheckedOut();
        }

        return DB::transaction(function () use ($employee, $point, $location, $distance, $today, $rule, $now, $existing, $replaceable): AttendanceRecord {
            $lateMinutes = $this->lateMinutes($rule, $now);

            $attributes = [
                'work_location_id' => $location->id,
                'check_in_at' => $now,
                'check_in_lat' => $point->latitude,
                'check_in_lng' => $point->longitude,
                'check_in_distance_m' => (int) round($distance),
                'check_in_accuracy_m' => $point->accuracy,
                'check_in_device' => $point->device,
                'check_in_ip' => $point->ip,
                'scheduled_start_at' => $rule->start,
                'scheduled_end_at' => $rule->end,
                'late_minutes' => $lateMinutes,
                'raw_late_minutes' => $lateMinutes,
                'justified_minutes' => 0,
                'status' => $lateMinutes > 0 ? AttendanceStatus::Late : AttendanceStatus::Present,
            ];

            if ($replaceable) {
                $before = $existing->only(['check_in_at', 'status', 'notes']);
                $existing->forceFill([...$attributes, 'notes' => null])->save();

                $existing->adjustments()->create([
                    'employee_id' => $employee->id,
                    'adjusted_by' => null,
                    'before' => $before,
                    'after' => $existing->only(['check_in_at', 'status', 'notes']),
                    'reason' => __('تحويل غياب تلقائي إلى حضور بعد تسجيل البصمة.'),
                ]);

                $record = $existing;
            } else {
                $record = AttendanceRecord::query()->create([
                    'employee_id' => $employee->id,
                    'work_date' => $today,
                    ...$attributes,
                ]);
            }

            $this->logEvent($employee, $record, 'check_in', $point, $distance, 'accepted', null, $record, $location);

            return $record;
        });
    }

    public function checkOut(Employee $employee, GeoPoint $point, ?int $preferredLocationId = null): AttendanceRecord
    {
        $record = $this->openRecord($employee);

        if ($record === null) {
            $this->logEvent($employee, null, 'check_out', $point, null, 'rejected', 'not_checked_in');

            throw AttendanceException::notCheckedIn();
        }

        $location = $record->workLocation ?? $this->locationsFor($employee)->first();
        $distance = null;

        if (config('hr.attendance.require_geofence_checkout', true)) {
            [$location, $distance] = $this->resolveLocation($employee, $point, 'check_out', $preferredLocationId);
        }

        if ($location === null) {
            throw AttendanceException::missingLocation();
        }

        $rule = $this->schedules->for($employee, Carbon::now());

        if (config('hr.attendance.enforce_punch_windows', true)
            && $rule->punchOutTo !== null
            && Carbon::now()->greaterThan($rule->punchOutTo)) {
            $this->logEvent($employee, $record, 'check_out', $point, $distance, 'rejected', 'punch_out_window_closed', $record, $location);

            throw AttendanceException::punchOutWindowClosed($rule->punchOutTo->format('H:i'));
        }

        return DB::transaction(function () use ($employee, $record, $point, $distance, $rule, $location): AttendanceRecord {
            $record->forceFill([
                'check_out_at' => Carbon::now(),
                'check_out_lat' => $point->latitude,
                'check_out_lng' => $point->longitude,
                'check_out_distance_m' => $distance !== null ? (int) round($distance) : null,
                'check_out_accuracy_m' => $point->accuracy,
                'check_out_device' => $point->device,
                'check_out_ip' => $point->ip,
            ]);

            $record->scheduled_start_at ??= $rule->start;
            $record->scheduled_end_at = $rule->end;

            $this->recalculate($employee, $record);
            $record->save();

            $this->logEvent($employee, $record, 'check_out', $point, $distance, 'accepted', null, $record, $location);

            return $record->refresh();
        });
    }

    /**
     * Complete an open record with the check-out time confirmed by an approver
     * (a forgotten check-out reported by the employee). The geofence is not
     * re-checked: the approval reason is the audit trail.
     */
    public function applyApprovedCheckout(AttendanceRecord $record, CarbonInterface $checkOutAt, string $reason, User $actor): AttendanceRecord
    {
        return DB::transaction(function () use ($record, $checkOutAt, $reason, $actor): AttendanceRecord {
            $record = AttendanceRecord::query()->lockForUpdate()->findOrFail($record->id);

            if ($record->check_in_at === null) {
                throw new \InvalidArgumentException(__('لا يوجد تسجيل حضور لهذا اليوم.'));
            }

            if ($record->check_out_at !== null) {
                throw new \InvalidArgumentException(__('تم تسجيل الانصراف لهذا اليوم مسبقاً.'));
            }

            if ($checkOutAt->lessThanOrEqualTo($record->check_in_at)) {
                throw new \InvalidArgumentException(__('وقت الانصراف يجب أن يكون بعد وقت الحضور.'));
            }

            $employee = $record->employee;
            $before = $record->only(['check_out_at', 'worked_minutes', 'late_minutes', 'early_leave_minutes', 'overtime_minutes', 'status', 'notes']);
            $note = __('اعتماد انصراف منسي: :reason', ['reason' => $reason]);

            $record->forceFill([
                'check_out_at' => $checkOutAt,
                'is_manual' => true,
                'notes' => trim(((string) $record->notes !== '' ? $record->notes."\n" : '').$note),
            ]);

            $this->recalculate($employee, $record);
            $record->save();

            $record->adjustments()->create([
                'employee_id' => $record->employee_id,
                'adjusted_by' => $actor->id,
                'before' => $before,
                'after' => $record->only(['check_out_at', 'worked_minutes', 'late_minutes', 'early_leave_minutes', 'overtime_minutes', 'status', 'notes']),
                'reason' => $note,
            ]);

            AuditLogger::log(
                'attendance.missed_checkout.approved',
                __('اعتماد انصراف منسي للموظف ').($employee?->full_name_ar ?? ''),
                $record,
                ['check_out_at' => $checkOutAt->toIso8601String(), 'reason' => $reason],
            );

            return $record->refresh();
        });
    }

    /**
     * Manual attendance recorded by an administrator.
     *
     * @param  array{work_date: string, check_in_at?: ?string, check_out_at?: ?string, work_location_id?: ?int, status?: ?string, notes: string}  $data
     */
    public function recordManual(Employee $employee, array $data, ?User $actor = null): AttendanceRecord
    {
        return DB::transaction(function () use ($employee, $data, $actor): AttendanceRecord {
            $record = AttendanceRecord::query()
                ->where('employee_id', $employee->id)
                ->whereDate('work_date', $data['work_date'])
                ->first();

            $before = $record?->only(['check_in_at', 'check_out_at', 'status', 'notes']);

            $record ??= new AttendanceRecord([
                'employee_id' => $employee->id,
                'work_date' => $data['work_date'],
            ]);

            $record->fill([
                'work_location_id' => $data['work_location_id'] ?? $employee->work_location_id,
                'check_in_at' => $data['check_in_at'] ?? null,
                'check_out_at' => $data['check_out_at'] ?? null,
                'status' => $data['status'] ?? AttendanceStatus::Present,
                'is_manual' => true,
                'notes' => $data['notes'],
            ]);

            if ($record->check_in_at !== null) {
                $this->recalculate($employee, $record);
            }

            $record->save();

            $record->adjustments()->create([
                'employee_id' => $employee->id,
                'adjusted_by' => $actor?->id,
                'before' => $before,
                'after' => $record->only(['check_in_at', 'check_out_at', 'status', 'notes']),
                'reason' => $data['notes'],
            ]);

            return $record->refresh();
        });
    }

    public function todayRecord(Employee $employee): ?AttendanceRecord
    {
        return AttendanceRecord::query()
            ->where('employee_id', $employee->id)
            ->whereDate('work_date', Carbon::now()->toDateString())
            ->first();
    }

    /**
     * The punch still awaiting a check-out. Records older than the window (a shift that
     * was never closed) are ignored so they cannot block the next working day.
     */
    public function openRecord(Employee $employee): ?AttendanceRecord
    {
        $since = Carbon::now()->subHours((int) config('hr.attendance.open_record_window_hours', 18));

        return AttendanceRecord::query()
            ->where('employee_id', $employee->id)
            ->whereNotNull('check_in_at')
            ->whereNull('check_out_at')
            ->where('check_in_at', '>=', $since)
            ->latest('check_in_at')
            ->first();
    }

    /**
     * Close records whose shift ended without a check-out so reports stay truthful.
     * Called by the nightly `hr:close-stale-attendance` command.
     */
    public function closeStaleRecords(?CarbonInterface $date = null): int
    {
        $cutoff = Carbon::parse($date?->toDateString() ?? Carbon::today()->toDateString())->startOfDay();

        $stale = AttendanceRecord::query()
            ->whereNotNull('check_in_at')
            ->whereNull('check_out_at')
            ->where('check_in_at', '<', $cutoff)
            ->get();

        foreach ($stale as $record) {
            $previous = ['status' => $record->getOriginal('status'), 'notes' => $record->notes];
            $note = trim(((string) $record->notes !== '' ? $record->notes."\n" : '').__('لم يُسجَّل الانصراف — أُغلق السجل تلقائياً.'));

            $record->forceFill([
                'status' => AttendanceStatus::Incomplete,
                'notes' => $note,
            ])->save();

            $record->adjustments()->create([
                'employee_id' => $record->employee_id,
                'adjusted_by' => null,
                'before' => $previous,
                'after' => ['status' => AttendanceStatus::Incomplete->value, 'notes' => $note],
                'reason' => __('إغلاق تلقائي لسجل حضور دون انصراف.'),
            ]);
        }

        return $stale->count();
    }

    /**
     * Create absence (or leave) records for every employee expected to work on the given date.
     */
    public function markAbsences(CarbonInterface $date): int
    {
        $day = Carbon::parse($date->toDateString());

        $isHoliday = OfficialHoliday::query()
            ->whereDate('start_date', '<=', $day)
            ->whereDate('end_date', '>=', $day)
            ->exists();

        if ($isHoliday) {
            return 0;
        }

        $created = 0;

        Employee::query()->active()->with(['workSchedule.days', 'manager.user', 'workLocation.manager.user'])->chunkById(200, function ($employees) use ($day, &$created): void {
            foreach ($employees as $employee) {
                $rule = $this->schedules->for($employee, $day);

                if (! $rule->isWorkingDay) {
                    continue;
                }

                $exists = AttendanceRecord::query()
                    ->where('employee_id', $employee->id)
                    ->whereDate('work_date', $day)
                    ->exists();

                if ($exists) {
                    continue;
                }

                $onLeave = LeaveRequest::query()
                    ->where('employee_id', $employee->id)
                    ->where('status', 'approved')
                    ->whereDate('start_date', '<=', $day)
                    ->whereDate('end_date', '>=', $day)
                    ->exists();

                AttendanceRecord::query()->create([
                    'employee_id' => $employee->id,
                    'work_location_id' => $employee->work_location_id,
                    'work_date' => $day->toDateString(),
                    'scheduled_start_at' => $rule->start,
                    'scheduled_end_at' => $rule->end,
                    'status' => $onLeave ? AttendanceStatus::Leave : AttendanceStatus::Absent,
                    'notes' => $onLeave ? __('إجازة معتمدة (تسجيل تلقائي)') : __('غياب (تسجيل تلقائي)'),
                ]);

                if (! $onLeave) {
                    $this->notifyAbsence($employee, $day);
                }

                $created++;
            }
        });

        return $created;
    }

    /**
     * Flag every employee who has not punched in within the configured window after
     * their shift start. Runs repeatedly, so it must stay idempotent.
     */
    public function markTodaysAbsences(?CarbonInterface $now = null): int
    {
        $now = $now !== null ? Carbon::parse($now->toDateTimeString()) : Carbon::now();
        $today = $now->toDateString();
        $threshold = (int) config('hr.attendance.absence_after_minutes', 60);

        $isHoliday = OfficialHoliday::query()
            ->whereDate('start_date', '<=', $now)
            ->whereDate('end_date', '>=', $now)
            ->exists();

        if ($isHoliday) {
            return 0;
        }

        $created = 0;

        Employee::query()->active()->with(['workSchedule.days', 'manager.user', 'workLocation.manager.user'])->chunkById(200, function ($employees) use ($now, $today, $threshold, &$created): void {
            foreach ($employees as $employee) {
                $rule = $this->schedules->for($employee, $now);

                if (! $rule->isWorkingDay || $now->lessThan($rule->start->copy()->addMinutes($threshold))) {
                    continue;
                }

                $exists = AttendanceRecord::query()
                    ->where('employee_id', $employee->id)
                    ->whereDate('work_date', $today)
                    ->exists();

                if ($exists) {
                    continue;
                }

                $onLeave = LeaveRequest::query()
                    ->where('employee_id', $employee->id)
                    ->where('status', 'approved')
                    ->whereDate('start_date', '<=', $today)
                    ->whereDate('end_date', '>=', $today)
                    ->exists();

                AttendanceRecord::query()->create([
                    'employee_id' => $employee->id,
                    'work_location_id' => $employee->work_location_id,
                    'work_date' => $today,
                    'scheduled_start_at' => $rule->start,
                    'scheduled_end_at' => $rule->end,
                    'status' => $onLeave ? AttendanceStatus::Leave : AttendanceStatus::Absent,
                    'notes' => $onLeave
                        ? __('إجازة معتمدة (تسجيل تلقائي)')
                        : __('غياب تلقائي: لم تُسجل بصمة حضور خلال :minutes دقيقة من بداية الدوام.', ['minutes' => $threshold]),
                ]);

                if (! $onLeave) {
                    $this->notifyAbsence($employee, $now);
                }

                $created++;
            }
        });

        return $created;
    }

    /**
     * True when the row was created by the automatic absence job and can still be
     * replaced by a genuine punch.
     */
    public function isAutoAbsence(AttendanceRecord $record): bool
    {
        return ! $record->is_manual
            && $record->check_in_at === null
            && $record->status === AttendanceStatus::Absent;
    }

    /**
     * Approve (part of) the recorded lateness so it is no longer counted against the employee.
     */
    public function justifyLate(AttendanceRecord $record, int $minutes, string $reason, ?User $actor = null): AttendanceRecord
    {
        return DB::transaction(function () use ($record, $minutes, $reason, $actor): AttendanceRecord {
            $raw = (int) ($record->raw_late_minutes ?? $record->late_minutes);
            $justified = min($raw, max(0, $minutes));

            $before = $record->only(['late_minutes', 'justified_minutes', 'status']);

            $record->forceFill([
                'raw_late_minutes' => $raw,
                'justified_minutes' => $justified,
                'late_minutes' => max(0, $raw - $justified - (int) $record->permission_justified_minutes),
            ]);

            if ($record->status === AttendanceStatus::Late && $record->late_minutes === 0) {
                $record->status = AttendanceStatus::Present;
            }

            $record->save();

            $record->adjustments()->create([
                'employee_id' => $record->employee_id,
                'adjusted_by' => $actor?->id,
                'before' => $before,
                'after' => $record->only(['late_minutes', 'justified_minutes', 'status']),
                'reason' => $reason,
            ]);

            AuditLogger::log('attendance.justified', 'تبرير تأخير: '.$reason, $record);

            return $record->refresh();
        });
    }

    /**
     * Turn a rejected punch attempt into an attendance record after human review.
     *
     * The geofence is deliberately bypassed here: the justification is the audit
     * trail that explains why an out-of-range attempt was accepted.
     */
    public function approveRejectedEvent(AttendanceEvent $event, string $reason, User $actor): AttendanceRecord
    {
        if ($event->result !== 'rejected') {
            throw new \InvalidArgumentException(__('لا يمكن اعتماد محاولة تمت معالجتها مسبقاً.'));
        }

        $employee = $event->employee;

        if ($employee === null) {
            throw new \InvalidArgumentException(__('المحاولة غير مرتبطة بموظف.'));
        }

        $at = $event->event_at?->copy() ?? Carbon::now();
        $date = $at->toDateString();
        $locationId = $event->work_location_id ?? $employee->work_location_id;
        $rule = $this->schedules->for($employee, $at);

        return DB::transaction(function () use ($event, $employee, $at, $date, $locationId, $rule, $reason, $actor): AttendanceRecord {
            $record = AttendanceRecord::query()
                ->where('employee_id', $employee->id)
                ->whereDate('work_date', $date)
                ->lockForUpdate()
                ->first();

            $before = $record?->only(['check_in_at', 'check_out_at', 'status', 'late_minutes']);

            $record ??= new AttendanceRecord([
                'employee_id' => $employee->id,
                'work_date' => $date,
            ]);

            if ($event->type === 'check_in') {
                if ($record->check_in_at !== null) {
                    throw new \InvalidArgumentException(__('يوجد تسجيل حضور لهذا اليوم بالفعل.'));
                }

                $lateMinutes = $this->lateMinutes($rule, $at);

                $record->fill([
                    'work_location_id' => $locationId,
                    'check_in_at' => $at,
                    'check_in_lat' => $event->latitude,
                    'check_in_lng' => $event->longitude,
                    'check_in_distance_m' => $event->distance_m,
                    'check_in_accuracy_m' => $event->accuracy_m,
                    'check_in_device' => $event->device,
                    'check_in_ip' => $event->ip,
                    'scheduled_start_at' => $rule->start,
                    'scheduled_end_at' => $rule->end,
                    'late_minutes' => $lateMinutes,
                    'raw_late_minutes' => $lateMinutes,
                    'justified_minutes' => 0,
                    'status' => $lateMinutes > 0 ? AttendanceStatus::Late : AttendanceStatus::Present,
                    'is_manual' => true,
                    'notes' => __('اعتماد محاولة مرفوضة: :reason', ['reason' => $reason]),
                ]);
            } else {
                if ($record->check_in_at === null) {
                    throw new \InvalidArgumentException(__('لا يوجد تسجيل حضور لهذا اليوم لاعتماد الانصراف.'));
                }

                $record->fill([
                    'work_location_id' => $record->work_location_id ?? $locationId,
                    'check_out_at' => $at,
                    'check_out_lat' => $event->latitude,
                    'check_out_lng' => $event->longitude,
                    'check_out_distance_m' => $event->distance_m,
                    'check_out_accuracy_m' => $event->accuracy_m,
                    'check_out_device' => $event->device,
                    'check_out_ip' => $event->ip,
                    'is_manual' => true,
                    'notes' => trim(($record->notes ?? '').' '.__('اعتماد محاولة مرفوضة: :reason', ['reason' => $reason])),
                ]);

                $this->recalculate($employee, $record);
            }

            $record->save();

            $event->forceFill([
                'result' => 'approved',
                'attendance_record_id' => $record->id,
                'meta' => array_merge($event->meta ?? [], [
                    'approved_by' => $actor->id,
                    'approved_at' => Carbon::now()->toIso8601String(),
                    'approval_reason' => $reason,
                ]),
            ])->save();

            $record->adjustments()->create([
                'employee_id' => $employee->id,
                'adjusted_by' => $actor->id,
                'before' => $before,
                'after' => $record->only(['check_in_at', 'check_out_at', 'status', 'late_minutes']),
                'reason' => __('اعتماد محاولة مرفوضة (:type): :reason', [
                    'type' => $event->type === 'check_in' ? __('حضور') : __('انصراف'),
                    'reason' => $reason,
                ]),
            ]);

            AuditLogger::log(
                'attendance.review.approved',
                __('اعتماد محاولة تسجيل مرفوضة للموظف ').$employee->full_name_ar,
                $record,
                ['event_id' => $event->id, 'reason' => $reason, 'type' => $event->type],
            );

            app(\App\Services\Notifications\NotificationService::class)->send(
                $employee,
                __('اعتماد محاولة تسجيل'),
                __('تم اعتماد محاولة :type بتاريخ :date الساعة :time بعد المراجعة.', [
                    'type' => $event->type === 'check_in' ? __('الحضور') : __('الانصراف'),
                    'date' => $date,
                    'time' => $at->format('H:i'),
                ]),
                'attendance',
                ['action' => 'review_approved', 'record_id' => (string) $record->id],
            );

            return $record->refresh();
        });
    }

    /**
     * Every location the employee may punch from today (primary + assigned, honouring validity dates).
     *
     * @return \Illuminate\Support\Collection<int, WorkLocation>
     */
    public function locationsFor(Employee $employee): \Illuminate\Support\Collection
    {
        $today = Carbon::now()->toDateString();

        $assigned = $employee->locations()
            ->where('work_locations.is_active', true)
            ->where(fn ($q) => $q->whereNull('employee_work_locations.valid_from')
                ->orWhereDate('employee_work_locations.valid_from', '<=', $today))
            ->where(fn ($q) => $q->whereNull('employee_work_locations.valid_to')
                ->orWhereDate('employee_work_locations.valid_to', '>=', $today))
            ->get();

        if ($employee->workLocation !== null && $employee->workLocation->is_active) {
            $assigned->push($employee->workLocation);
        }

        return $assigned
            ->filter(fn (WorkLocation $location): bool => $location->latitude !== null && $location->longitude !== null)
            ->unique('id')
            ->values();
    }

    /**
     * Resolve the nearest allowed location and assert the punch falls inside its geofence.
     *
     * @return array{0: WorkLocation, 1: float}
     */
    private function resolveLocation(Employee $employee, GeoPoint $point, string $type, ?int $preferredLocationId = null): array
    {
        if ($point->isMock && ! config('hr.attendance.allow_mock_location', false)) {
            $this->logEvent($employee, null, $type, $point, null, 'rejected', 'mock_location');

            throw AttendanceException::mockLocationDetected();
        }

        $maxAccuracy = (float) config('hr.attendance.max_accuracy_m', 100);

        if ($point->accuracy > 0 && $point->accuracy > $maxAccuracy) {
            $this->logEvent($employee, null, $type, $point, null, 'rejected', 'low_accuracy');

            throw AttendanceException::lowAccuracy(round($point->accuracy, 1), $maxAccuracy);
        }

        $locations = $this->locationsFor($employee);

        if ($locations->isEmpty()) {
            throw AttendanceException::missingLocation();
        }

        $slack = $this->geofenceSlack($point);

        if ($preferredLocationId !== null) {
            $preferred = $locations->firstWhere('id', $preferredLocationId);

            if ($preferred === null) {
                $this->logEvent($employee, null, $type, $point, null, 'rejected', 'location_not_assigned');

                throw AttendanceException::locationNotAssigned();
            }

            $distance = (float) Geo::distanceMeters(
                $point->latitude,
                $point->longitude,
                (float) $preferred->latitude,
                (float) $preferred->longitude,
            );

            if ($preferred->containsPoint($point->latitude, $point->longitude, $slack)) {
                return [$preferred, $distance];
            }

            $this->logEvent($employee, null, $type, $point, $distance, 'rejected', 'outside_geofence', null, $preferred);

            throw AttendanceException::outsideGeofence(
                (int) round($distance),
                (int) $preferred->geofence_radius_m,
                $preferred->name_ar,
            );
        }

        $measured = $locations->map(function (WorkLocation $location) use ($point): array {
            return [
                'location' => $location,
                'distance' => Geo::distanceMeters(
                    $point->latitude,
                    $point->longitude,
                    (float) $location->latitude,
                    (float) $location->longitude,
                ),
                'gap' => $location->distanceToGeofence($point->latitude, $point->longitude),
            ];
        })->sortBy('gap')->values();

        foreach ($measured as $candidate) {
            /** @var WorkLocation $location */
            $location = $candidate['location'];

            if ($location->containsPoint($point->latitude, $point->longitude, $slack)) {
                return [$location, (float) $candidate['distance']];
            }
        }

        $nearest = $measured->first();
        /** @var WorkLocation $location */
        $location = $nearest['location'];
        $distance = (float) $nearest['distance'];

        $this->logEvent($employee, null, $type, $point, $distance, 'rejected', 'outside_geofence', null, $location);

        throw AttendanceException::outsideGeofence(
            (int) round($distance),
            (int) $location->geofence_radius_m,
            $location->name_ar,
        );
    }

    /**
     * A small circle (2–4 m) only works when the GPS accuracy reported by the
     * device is folded into the check; accuracy is capped to stay meaningful.
     */
    private function geofenceSlack(GeoPoint $point): float
    {
        if (! config('hr.attendance.use_accuracy_slack', true)) {
            return 0.0;
        }

        $cap = max(0.0, (float) config('hr.attendance.geofence_slack_m', 25));

        return min(max(0.0, (float) $point->accuracy), $cap);
    }

    private function lateMinutes(ScheduleRule $rule, CarbonInterface $at): int
    {
        if (! $rule->isWorkingDay) {
            return 0;
        }

        $allowed = $rule->allowedCheckInUntil();

        return $at->greaterThan($allowed) ? (int) $allowed->diffInMinutes($at) : 0;
    }

    private function assertPunchInAllowed(Employee $employee, ScheduleRule $rule, CarbonInterface $now, GeoPoint $point, float $distance, ?WorkLocation $location = null): void
    {
        if (! $rule->isWorkingDay && ! config('hr.attendance.allow_offday_punch', false)) {
            $this->logEvent($employee, null, 'check_in', $point, $distance, 'rejected', 'not_working_day', null, $location);

            throw AttendanceException::notWorkingDay();
        }

        if (! config('hr.attendance.enforce_punch_windows', true)) {
            return;
        }

        if (! $rule->isWithinPunchInWindow($now)) {
            $reason = $rule->punchInFrom !== null && $now->lessThan($rule->punchInFrom)
                ? 'punch_too_early'
                : 'punch_window_closed';

            $this->logEvent($employee, null, 'check_in', $point, $distance, 'rejected', $reason, null, $location);

            throw $reason === 'punch_too_early'
                ? AttendanceException::punchTooEarly($rule->punchInFrom->format('H:i'))
                : AttendanceException::punchWindowClosed($rule->punchInTo?->format('H:i') ?? '—');
        }
    }

    private function recalculate(Employee $employee, AttendanceRecord $record): void
    {
        if ($record->check_in_at === null || $record->check_out_at === null) {
            return;
        }

        $rule = $this->schedules->for($employee, $record->check_in_at);
        $dailyMinutes = $rule->dailyMinutes;

        $gross = (int) $record->check_in_at->diffInMinutes($record->check_out_at);
        $worked = max(0, $gross - ($gross > 360 ? $rule->breakMinutes : 0));

        $end = $rule->end;
        if ($end->lessThan($record->check_in_at)) {
            $end->addDay();
        }

        $early = $record->check_out_at->lessThan($end)
            ? max(0, (int) $record->check_out_at->diffInMinutes($end) - $rule->earlyLeaveGraceMinutes)
            : 0;

        $rawOvertime = max(0, $worked - $dailyMinutes);
        $overtime = $rawOvertime >= $rule->overtimeMinimumMinutes ? $rawOvertime : 0;
        $late = (int) ($record->late_minutes ?? 0);

        $status = match (true) {
            $worked < (int) ($dailyMinutes / 2) => AttendanceStatus::Incomplete,
            $overtime > 0 => AttendanceStatus::Overtime,
            $late > 0 => AttendanceStatus::Late,
            default => AttendanceStatus::Present,
        };

        $record->forceFill([
            'scheduled_start_at' => $record->scheduled_start_at ?? $rule->start,
            'scheduled_end_at' => $end,
            'worked_minutes' => $worked,
            'early_leave_minutes' => $early,
            'raw_early_leave_minutes' => $early,
            'overtime_minutes' => $overtime,
            'status' => $status,
        ]);

        app(AttendancePermissionService::class)->syncRecord($record);
    }

    private function firstRejectedEvent(Employee $employee, string $type): ?AttendanceEvent
    {
        return AttendanceEvent::query()
            ->where('employee_id', $employee->id)
            ->where('type', $type)
            ->where('result', 'rejected')
            ->whereDate('event_at', Carbon::now()->toDateString())
            ->orderBy('id')
            ->first();
    }

    private function logEvent(
        Employee $employee,
        ?AttendanceRecord $record,
        string $type,
        GeoPoint $point,
        ?float $distance,
        string $result,
        ?string $reason = null,
        ?AttendanceRecord $related = null,
        ?WorkLocation $location = null,
    ): AttendanceEvent {
        if ($result === 'rejected') {
            $existing = $this->firstRejectedEvent($employee, $type);

            if ($existing !== null) {
                // Only the first attempt of the day is kept; later ones are counted on it.
                $meta = $existing->meta ?? [];
                $meta['attempts'] = (int) ($meta['attempts'] ?? 1) + 1;
                $meta['last_attempt_at'] = Carbon::now()->toIso8601String();

                $existing->forceFill(['meta' => $meta])->save();

                return $existing;
            }
        }

        return AttendanceEvent::query()->create([
            'attendance_record_id' => $record?->id ?? $related?->id,
            'employee_id' => $employee->id,
            'work_location_id' => $location?->id,
            'type' => $type,
            'event_at' => Carbon::now(),
            'latitude' => $point->latitude,
            'longitude' => $point->longitude,
            'distance_m' => $distance !== null ? (int) round($distance) : null,
            'accuracy_m' => $point->accuracy,
            'is_mock_location' => $point->isMock,
            'device' => $point->device,
            'ip' => $point->ip,
            'result' => $result,
            'rejection_reason' => $reason,
        ]);
    }

    /**
     * Tell the direct manager (and the site manager) that an employee was
     * flagged absent, so the dashboard alert is not the only signal.
     */
    private function notifyAbsence(Employee $employee, CarbonInterface $day): void
    {
        $date = Carbon::parse($day->toDateString())->toDateString();

        $recipients = collect([
            $employee->manager?->user,
            $employee->workLocation?->manager?->user,
        ])->filter()->unique('id');

        foreach ($recipients as $recipient) {
            if ($recipient->id === $employee->user_id) {
                continue;
            }

            $this->notifications->send(
                $recipient,
                __('غياب موظف'),
                __('تم رصد غياب :name بتاريخ :date دون تسجيل بصمة حضور.', [
                    'name' => $employee->full_name_ar,
                    'date' => $date,
                ]),
                'absence',
                ['employee_id' => $employee->id, 'date' => $date],
            );
        }
    }
}
