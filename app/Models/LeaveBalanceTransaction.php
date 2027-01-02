<?php

namespace App\Models;

use App\Enums\LeaveTransactionType;
use App\Enums\LeaveUnit;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveBalanceTransaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'employee_id',
        'leave_type_id',
        'leave_request_id',
        'type',
        'quantity',
        'unit',
        'minutes',
        'balance_before_minutes',
        'balance_after_minutes',
        'reason',
        'period_key',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'type' => LeaveTransactionType::class,
            'unit' => LeaveUnit::class,
            'quantity' => 'decimal:2',
            'minutes' => 'integer',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class);
    }

    public function leaveRequest(): BelongsTo
    {
        return $this->belongsTo(LeaveRequest::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
