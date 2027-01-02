<?php

namespace App\Services\Leave;

use App\Enums\LeaveAccrualMode;
use App\Enums\LeaveTransactionType;
use App\Enums\LeaveUnit;
use App\Models\Employee;
use App\Models\EmployeeLeaveBalance;
use App\Models\LeaveBalanceTransaction;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\User;
use App\Services\Notifications\NotificationService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class LeaveBalanceService
{
    /**
     * Returns the employee's balance row for a leave type and year, creating it
     * on first access. Creation applies the type's accrual policy:
     *  - yearly: full annual entitlement is credited once;
     *  - monthly: 1/12 is credited for every elapsed month (from hire month);
     * and the remaining balance of the previous year is carried over when
     * the leave type allows it. All automatic credits are written to the
     * balance ledger with a unique period key, so repeated calls are safe.
     */
    public function ensureBalance(Employee $employee, LeaveType $type, int $year): EmployeeLeaveBalance
    {
        return DB::transaction(function () use ($employee, $type, $year): EmployeeLeaveBalance {
            $balance = EmployeeLeaveBalance::query()
                ->where('employee_id', $employee->id)
                ->where('leave_type_id', $type->id)
                ->where('year', $year)
                ->first();

            if ($balance === null) {
                $balance = EmployeeLeaveBalance::query()->create([
                    'employee_id' => $employee->id,
                    'leave_type_id' => $type->id,
                    'year' => $year,
                    'balance_minutes' => 0,
                    'used_minutes' => 0,
                    'carried_minutes' => 0,
                ]);

                if ($type->accrual_mode === LeaveAccrualMode::Monthly) {
                    $this->accrueDueMonths($balance, $employee, $type);
                } elseif ((float) $type->annual_days > 0) {
                    $this->postTransaction(
                        $balance,
                        $type,
                        LeaveTransactionType::Accrual,
                        (float) $type->annual_days,
                        LeaveUnit::Days,
                        __('استحقاق سنوي لسنة :year', ['year' => $year]),
                        periodKey: "grant-{$year}",
                    );
                }
            } else {
                // The scheduler may not have run yet; catch up monthly accrual.
                $this->accrueDueMonths($balance, $employee, $type);
            }

            $this->carryOverFromPreviousYear($balance->refresh(), $employee, $type);

            return $balance->refresh();
        });
    }

    /**
     * Runs accrual and carry-over for every active employee for the given
     * year. Safe to call repeatedly (daily schedule).
     *
     * @return array{year: int, employees: int, balances: int}
     */
    public function processYear(?int $year = null): array
    {
        $year ??= (int) Carbon::now()->year;

        $types = LeaveType::query()
            ->active()
            ->where('deducts_balance', true)
            ->orderBy('sort_order')
            ->get();

        $employeesCount = 0;
        $balancesCount = 0;

        Employee::query()->active()->chunk(100, function ($employees) use ($types, $year, &$employeesCount, &$balancesCount): void {
            foreach ($employees as $employee) {
                $employeesCount++;

                foreach ($types as $type) {
                    $this->ensureBalance($employee, $type, $year);
                    $balancesCount++;
                }
            }
        });

        return ['year' => $year, 'employees' => $employeesCount, 'balances' => $balancesCount];
    }

    public function minutesFor(Employee $employee, LeaveUnit $unit, float $quantity): int
    {
        $dailyHours = (float) ($employee->daily_hours ?? 8);

        return (int) round(match ($unit) {
            LeaveUnit::Days => $quantity * $dailyHours * 60,
            LeaveUnit::Hours => $quantity * 60,
            LeaveUnit::HalfDay => $quantity * ($dailyHours / 2) * 60,
        });
    }

    /**
     * Manual add / deduct / correction from the admin panel.
     */
    public function charge(
        Employee $employee,
        LeaveType $type,
        LeaveTransactionType $operation,
        float $quantity,
        LeaveUnit $unit,
        ?string $reason = null,
        ?User $actor = null,
        ?int $year = null,
        ?string $periodKey = null,
    ): LeaveBalanceTransaction {
        if ($quantity <= 0) {
            throw new InvalidArgumentException('الكمية يجب أن تكون أكبر من صفر.');
        }

        $year ??= (int) Carbon::now()->year;

        return DB::transaction(function () use ($employee, $type, $operation, $quantity, $unit, $reason, $actor, $year, $periodKey): LeaveBalanceTransaction {
            $balance = $this->ensureBalance($employee, $type, $year);

            $transaction = $this->postTransaction(
                $balance,
                $type,
                $operation,
                $quantity,
                $unit,
                $reason,
                $actor,
                $periodKey,
                notify: true,
            );

            if ($transaction === null) {
                throw new InvalidArgumentException('الكمية يجب أن تكون أكبر من صفر.');
            }

            return $transaction;
        });
    }

    /**
     * Non-mutating preview (apart from ensuring the year bucket exists) used
     * by the approval screens so the approver sees the balance before acting.
     *
     * @return array<string, mixed>
     */
    public function checkForRequest(LeaveRequest $request): array
    {
        $type = $request->leaveType;
        $employee = $request->employee;
        [$quantity, $unit] = $this->requestedQuantity($request);
        $requestedMinutes = $this->minutesFor($employee, $unit, $quantity);
        $year = (int) $request->start_date->year;
        $balance = $this->ensureBalance($employee, $type, $year);
        $available = (int) $balance->balance_minutes;
        $dailyHours = max((float) ($employee->daily_hours ?? 8), 1);
        $deducts = (bool) $type->deducts_balance;

        return [
            'year' => $year,
            'deducts_balance' => $deducts,
            'balance_minutes' => $available,
            'requested_minutes' => $requestedMinutes,
            'after_minutes' => $available - $requestedMinutes,
            'balance_days' => round($available / 60 / $dailyHours, 2),
            'balance_hours' => round($available / 60, 2),
            'requested_days' => round($requestedMinutes / 60 / $dailyHours, 2),
            'requested_hours' => round($requestedMinutes / 60, 2),
            'after_days' => round(($available - $requestedMinutes) / 60 / $dailyHours, 2),
            'after_hours' => round(($available - $requestedMinutes) / 60, 2),
            'sufficient' => ! $deducts || $available >= $requestedMinutes,
            'accrual_mode' => $type->accrual_mode?->value ?? LeaveAccrualMode::Yearly->value,
            'carry_over' => (bool) $type->carry_over,
            'max_carry_over_days' => $type->max_carry_over_days !== null ? (float) $type->max_carry_over_days : null,
        ];
    }

    public function approvalHint(LeaveRequest $request): string
    {
        $check = $this->checkForRequest($request);

        if (! $check['deducts_balance']) {
            return __('هذا النوع من الإجازات لا يخصم من الرصيد.');
        }

        if (! $check['sufficient']) {
            return __('الرصيد غير كافٍ: المتاح :available يوم والمطلوب :requested يوم.', [
                'available' => $this->formatNumber((float) $check['balance_days']),
                'requested' => $this->formatNumber((float) $check['requested_days']),
            ]);
        }

        return __('الرصيد الحالي :available يوم · المطلوب :requested يوم · المتبقي بعد الاعتماد :after يوم.', [
            'available' => $this->formatNumber((float) $check['balance_days']),
            'requested' => $this->formatNumber((float) $check['requested_days']),
            'after' => $this->formatNumber((float) $check['after_days']),
        ]);
    }

    public function deductForRequest(LeaveRequest $request, ?User $actor = null): LeaveBalanceTransaction
    {
        $type = $request->leaveType;
        [$quantity, $unit] = $this->requestedQuantity($request);
        $minutes = $this->minutesFor($request->employee, $unit, $quantity);

        if ($minutes <= 0) {
            throw new InvalidArgumentException('لا يمكن اعتماد طلب إجازة بدون مدة صالحة.');
        }

        $year = (int) $request->start_date->year;
        $balance = $this->ensureBalance($request->employee, $type, $year);

        if ($balance->balance_minutes < $minutes) {
            $dailyHours = max((float) ($request->employee->daily_hours ?? 8), 1);

            throw new InvalidArgumentException(__('رصيد الإجازة غير كافٍ لاعتماد الطلب: المتاح :available يوم والمطلوب :requested يوم.', [
                'available' => $this->formatNumber(round($balance->balance_minutes / 60 / $dailyHours, 2)),
                'requested' => $this->formatNumber(round($minutes / 60 / $dailyHours, 2)),
            ]));
        }

        return DB::transaction(function () use ($request, $balance, $minutes, $type, $actor, $quantity, $unit): LeaveBalanceTransaction {
            $transaction = $this->postTransaction(
                $balance->refresh(),
                $type,
                LeaveTransactionType::Deduct,
                $quantity,
                $unit,
                'اعتماد طلب إجازة رقم '.$request->id,
                $actor,
                leaveRequestId: $request->id,
                minutesOverride: $minutes,
            );

            if ($transaction === null) {
                throw new InvalidArgumentException('لا يمكن اعتماد طلب إجازة بدون مدة صالحة.');
            }

            return $transaction;
        });
    }

    public function restoreForRequest(LeaveRequest $request, ?User $actor = null): void
    {
        DB::transaction(function () use ($request, $actor): void {
            $type = $request->leaveType;
            [$quantity, $unit] = $this->requestedQuantity($request);
            $minutes = $this->minutesFor($request->employee, $unit, $quantity);

            $balance = $this->ensureBalance($request->employee, $type, (int) $request->start_date->year);
            $before = $balance->balance_minutes;

            $balance->forceFill([
                'balance_minutes' => $before + $minutes,
                'used_minutes' => max(0, $balance->used_minutes - $minutes),
            ])->save();

            LeaveBalanceTransaction::query()->create([
                'employee_id' => $request->employee_id,
                'leave_type_id' => $type->id,
                'leave_request_id' => $request->id,
                'type' => LeaveTransactionType::Add,
                'quantity' => $quantity,
                'unit' => $unit,
                'minutes' => $minutes,
                'balance_before_minutes' => $before,
                'balance_after_minutes' => $before + $minutes,
                'reason' => 'إلغاء طلب إجازة رقم '.$request->id,
                'created_by' => $actor?->id,
            ]);
        });
    }

    private function accrueDueMonths(EmployeeLeaveBalance $balance, Employee $employee, LeaveType $type): void
    {
        if ($type->accrual_mode !== LeaveAccrualMode::Monthly || (float) $type->annual_days <= 0) {
            return;
        }

        $year = (int) $balance->year;
        $months = $this->accruableMonths($employee, $year);

        if ($months === []) {
            return;
        }

        $annualMinutes = $this->minutesFor($employee, LeaveUnit::Days, (float) $type->annual_days);
        $monthlyMinutes = (int) round($annualMinutes / 12);

        if ($monthlyMinutes <= 0) {
            return;
        }

        $dailyHours = max((float) ($employee->daily_hours ?? 8), 1);
        $monthlyDays = round($monthlyMinutes / 60 / $dailyHours, 2);

        foreach ($months as $month) {
            $periodKey = sprintf('accrual-%d-%02d', $year, $month);

            if ($this->periodAlreadyPosted($employee->id, $type->id, LeaveTransactionType::Accrual, $periodKey)) {
                continue;
            }

            $this->postTransaction(
                $balance,
                $type,
                LeaveTransactionType::Accrual,
                $monthlyDays,
                LeaveUnit::Days,
                __('استحقاق شهري :month/:year', ['month' => $month, 'year' => $year]),
                periodKey: $periodKey,
                minutesOverride: $monthlyMinutes,
            );
        }
    }

    /**
     * @return array<int, int>
     */
    private function accruableMonths(Employee $employee, int $year): array
    {
        $now = Carbon::now();

        if ($year > $now->year) {
            return [];
        }

        $hire = $employee->hire_date !== null ? Carbon::parse($employee->hire_date) : null;

        if ($hire !== null && $hire->year > $year) {
            return [];
        }

        $lastMonth = $year < $now->year ? 12 : $now->month;
        $firstMonth = 1;

        if ($hire !== null && $hire->year === $year) {
            $firstMonth = max(1, $hire->month);
        }

        if ($lastMonth < $firstMonth) {
            return [];
        }

        return range($firstMonth, $lastMonth);
    }

    private function carryOverFromPreviousYear(EmployeeLeaveBalance $balance, Employee $employee, LeaveType $type): void
    {
        if (! $type->carry_over) {
            return;
        }

        $year = (int) $balance->year;

        if ($year <= 1) {
            return;
        }

        $previous = EmployeeLeaveBalance::query()
            ->where('employee_id', $employee->id)
            ->where('leave_type_id', $type->id)
            ->where('year', $year - 1)
            ->first();

        if ($previous === null) {
            return;
        }

        $periodKey = sprintf('carryover-%d-%d', $year - 1, $year);

        if ($this->periodAlreadyPosted($employee->id, $type->id, LeaveTransactionType::CarryOver, $periodKey)) {
            return;
        }

        $remaining = (int) $previous->balance_minutes;

        if ($remaining <= 0) {
            return;
        }

        $carried = $remaining;
        $maxDays = (float) ($type->max_carry_over_days ?? 0);

        if ($maxDays > 0) {
            $carried = min($remaining, $this->minutesFor($employee, LeaveUnit::Days, $maxDays));
        }

        if ($carried <= 0) {
            return;
        }

        $dailyHours = max((float) ($employee->daily_hours ?? 8), 1);
        $quantity = round($carried / 60 / $dailyHours, 2);

        $this->postTransaction(
            $balance,
            $type,
            LeaveTransactionType::CarryOver,
            $quantity,
            LeaveUnit::Days,
            __('ترحيل رصيد :from إلى :to', ['from' => $year - 1, 'to' => $year]),
            periodKey: $periodKey,
            minutesOverride: $carried,
            countsAsCarried: true,
        );
    }

    private function postTransaction(
        EmployeeLeaveBalance $balance,
        LeaveType $type,
        LeaveTransactionType $operation,
        float $quantity,
        LeaveUnit $unit,
        ?string $reason = null,
        ?User $actor = null,
        ?string $periodKey = null,
        ?int $minutesOverride = null,
        ?int $leaveRequestId = null,
        bool $notify = false,
        bool $countsAsCarried = false,
    ): ?LeaveBalanceTransaction {
        if ($periodKey !== null && $this->periodAlreadyPosted($balance->employee_id, $type->id, $operation, $periodKey)) {
            return null;
        }

        $employee = $balance->employee;
        $minutes = $minutesOverride ?? $this->minutesFor($employee, $unit, $quantity);

        if ($minutes <= 0) {
            return null;
        }

        $signed = $operation === LeaveTransactionType::Deduct ? -$minutes : $minutes;
        $before = $balance->balance_minutes;
        $after = $before + $signed;

        if ($after < 0) {
            throw new InvalidArgumentException('الرصيد غير كافٍ لتنفيذ العملية.');
        }

        $updates = ['balance_minutes' => $after];

        if ($operation === LeaveTransactionType::Deduct) {
            $updates['used_minutes'] = $balance->used_minutes + $minutes;
        }

        if ($countsAsCarried) {
            $updates['carried_minutes'] = $balance->carried_minutes + $minutes;
        }

        $balance->forceFill($updates)->save();

        $transaction = LeaveBalanceTransaction::query()->create([
            'employee_id' => $balance->employee_id,
            'leave_type_id' => $type->id,
            'leave_request_id' => $leaveRequestId,
            'type' => $operation,
            'quantity' => $quantity,
            'unit' => $unit,
            'minutes' => $signed,
            'balance_before_minutes' => $before,
            'balance_after_minutes' => $after,
            'reason' => $reason,
            'period_key' => $periodKey,
            'created_by' => $actor?->id,
        ]);

        if ($notify) {
            $this->notifyBalanceChange($employee, $type, $operation, $quantity, $unit, $after);
        }

        return $transaction;
    }

    private function periodAlreadyPosted(int $employeeId, int $leaveTypeId, LeaveTransactionType $operation, string $periodKey): bool
    {
        return LeaveBalanceTransaction::query()
            ->where('employee_id', $employeeId)
            ->where('leave_type_id', $leaveTypeId)
            ->where('type', $operation)
            ->where('period_key', $periodKey)
            ->exists();
    }

    private function formatNumber(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2), '0'), '.');
    }

    private function notifyBalanceChange(Employee $employee, LeaveType $type, LeaveTransactionType $operation, float $quantity, LeaveUnit $unit, int $balanceMinutes): void
    {
        if ($operation === LeaveTransactionType::Deduct) {
            return;
        }

        $dailyHours = (float) ($employee->daily_hours ?: config('hr.attendance.daily_hours', 8));

        app(NotificationService::class)->send(
            $employee,
            __('تحديث رصيد الإجازات'),
            __('تمت إضافة :quantity :unit إلى رصيد :type. الرصيد الحالي :balance يوم.', [
                'quantity' => rtrim(rtrim(number_format($quantity, 2), '0'), '.'),
                'unit' => match ($unit) {
                    LeaveUnit::Hours => __('ساعة'),
                    LeaveUnit::HalfDay => __('نصف يوم'),
                    default => __('يوم'),
                },
                'type' => $type->name_ar,
                'balance' => round($balanceMinutes / 60 / max($dailyHours, 1), 2),
            ]),
            'leave_balance',
            ['leave_type_id' => (string) $type->id, 'transaction' => $operation->value],
        );
    }

    /**
     * Quantity in the unit the employee originally requested, so the ledger
     * keeps days / half-days / hours intact.
     *
     * @return array{0: float, 1: LeaveUnit}
     */
    private function requestedQuantity(LeaveRequest $request): array
    {
        $unit = $request->unit instanceof LeaveUnit
            ? $request->unit
            : (LeaveUnit::tryFrom((string) $request->unit) ?? LeaveUnit::Days);

        return match ($unit) {
            LeaveUnit::Hours => [(float) ($request->hours ?? 0), LeaveUnit::Hours],
            LeaveUnit::HalfDay => [max((float) $request->days * 2, 0.0), LeaveUnit::HalfDay],
            default => [(float) $request->days, LeaveUnit::Days],
        };
    }
}
