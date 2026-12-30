<?php

namespace App\Models;

use App\Enums\MissedCheckoutStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MissedCheckoutRequest extends Model
{
    protected $fillable = [
        'employee_id',
        'attendance_record_id',
        'work_date',
        'claimed_check_out_at',
        'reason',
        'status',
        'decided_by',
        'decided_at',
        'approved_check_out_at',
        'decision_note',
    ];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'claimed_check_out_at' => 'datetime',
            'approved_check_out_at' => 'datetime',
            'decided_at' => 'datetime',
            'status' => MissedCheckoutStatus::class,
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function record(): BelongsTo
    {
        return $this->belongsTo(AttendanceRecord::class, 'attendance_record_id');
    }

    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', MissedCheckoutStatus::Pending->value);
    }

    public function isPending(): bool
    {
        return $this->status === MissedCheckoutStatus::Pending;
    }
}
