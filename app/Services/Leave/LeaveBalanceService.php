<?php

namespace App\Services\Leave;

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
    public function ensureBalance(Employee $employee, LeaveType $type, int $year): EmployeeLeaveBalance
    {
        $balance = EmployeeLeaveBalance::query()->firstOrCreate(
            [
                'employee_id' => $employee->id,
                'leave_type_id' => $type->id,
                'year' => $year,
            ],
            [
                'balance_minutes' => $this->minutesFor($employee, LeaveUnit::Days, (float) $type->annual_days),
            ],
        );

        return $balance;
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

    public function charge(
        Employee $employee,
        LeaveType $type,
        LeaveTransactionType $operation,
        float $quantity,
        LeaveUnit $unit,
        ?string $reason = null,
        ?User $actor = null,
        ?int $year = null,
    ): LeaveBalanceTransaction {
        if ($quantity <= 0) {
            throw new InvalidArgumentException('الكمية يجب أن تكون أكبر من صفر.');
        }

        $year ??= (int) Carbon::now()->year;

        return DB::transaction(function () use ($employee, $type, $operation, $quantity, $unit, $reason, $actor, $year): LeaveBalanceTransaction {
            $balance = $this->ensureBalance($employee, $type, $year);
            $balance->refresh();

            $minutes = $this->minutesFor($employee, $unit, $quantity);
            $signed = $operation === LeaveTransactionType::Add ? $minutes : -$minutes;
            $before = $balance->balance_minutes;
            $after = $before + $signed;

            if ($after < 0) {
                throw new InvalidArgumentException('الرصيد غير كافٍ لتنفيذ العملية.');
            }

            $balance->forceFill([
                'balance_minutes' => $after,
                'used_minutes' => $operation === LeaveTransactionType::Deduct
                    ? $balance->used_minutes + $minutes
                    : $balance->used_minutes,
            ])->save();

            $transaction = LeaveBalanceTransaction::query()->create([
                'employee_id' => $employee->id,
                'leave_type_id' => $type->id,
                'type' => $operation,
                'quantity' => $quantity,
                'unit' => $unit,
                'minutes' => $signed,
                'balance_before_minutes' => $before,
                'balance_after_minutes' => $after,
                'reason' => $reason,
                'created_by' => $actor?->id,
            ]);

            $this->notifyBalanceChange($employee, $type, $operation, $quantity, $unit, $after);

            return $transaction;
        });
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
            throw new InvalidArgumentException('رصيد الإجازة غير كافٍ لاعتماد الطلب.');
        }

        return DB::transaction(function () use ($request, $balance, $minutes, $type, $actor, $quantity, $unit): LeaveBalanceTransaction {
            $before = $balance->balance_minutes;
            $after = $before - $minutes;

            $balance->forceFill([
                'balance_minutes' => $after,
                'used_minutes' => $balance->used_minutes + $minutes,
            ])->save();

            return LeaveBalanceTransaction::query()->create([
                'employee_id' => $request->employee_id,
                'leave_type_id' => $type->id,
                'leave_request_id' => $request->id,
                'type' => LeaveTransactionType::Deduct,
                'quantity' => $quantity,
                'unit' => $unit,
                'minutes' => -$minutes,
                'balance_before_minutes' => $before,
                'balance_after_minutes' => $after,
                'reason' => 'اعتماد طلب إجازة رقم '.$request->id,
                'created_by' => $actor?->id,
            ]);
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

    /**
     * @return array{0: float, 1: LeaveUnit}
     */
    private function requestedQuantity(LeaveRequest $request): array
    {
        if ((float) $request->days > 0) {
            return [(float) $request->days, LeaveUnit::Days];
        }

        return [(float) ($request->hours ?? 0), LeaveUnit::Hours];
    }
}
