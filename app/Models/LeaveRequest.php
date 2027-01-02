<?php

namespace App\Models;

use App\Enums\LeaveRequestStatus;
use App\Enums\LeaveUnit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class LeaveRequest extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'employee_id',
        'leave_type_id',
        'start_date',
        'end_date',
        'unit',
        'days',
        'hours',
        'reason',
        'attachment_path',
        'status',
        'submitted_at',
        'decided_at',
        'decided_by',
        'decision_notes',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'unit' => LeaveUnit::class,
            'status' => LeaveRequestStatus::class,
            'days' => 'decimal:2',
            'hours' => 'decimal:2',
            'submitted_at' => 'datetime',
            'decided_at' => 'datetime',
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

    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(LeaveApproval::class);
    }

    public function pendingApproval(): ?LeaveApproval
    {
        return $this->approvals
            ->where('status', 'pending')
            ->sortBy('level')
            ->first();
    }

    public function pendingStageLabel(): ?string
    {
        $pending = $this->pendingApproval();

        if ($pending === null) {
            return null;
        }

        return $pending->level === \App\Services\Leave\LeaveRequestService::LEVEL_MANAGER
            ? __('بانتظار المدير المباشر')
            : __('بانتظار الموارد البشرية');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', LeaveRequestStatus::Pending);
    }

    public function scopeOverlapping(Builder $query, string $from, string $to): Builder
    {
        return $query->whereDate('start_date', '<=', $to)
            ->whereDate('end_date', '>=', $from);
    }
}
