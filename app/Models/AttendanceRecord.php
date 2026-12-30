<?php

namespace App\Models;

use App\Enums\AttendanceStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class AttendanceRecord extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'employee_id',
        'work_location_id',
        'leave_announcement_id',
        'work_date',
        'check_in_at',
        'check_out_at',
        'scheduled_start_at',
        'scheduled_end_at',
        'check_in_lat',
        'check_in_lng',
        'check_out_lat',
        'check_out_lng',
        'check_in_distance_m',
        'check_out_distance_m',
        'check_in_accuracy_m',
        'check_out_accuracy_m',
        'check_in_device',
        'check_out_device',
        'check_in_ip',
        'check_out_ip',
        'worked_minutes',
        'late_minutes',
        'raw_late_minutes',
        'justified_minutes',
        'early_leave_minutes',
        'raw_early_leave_minutes',
        'permission_minutes',
        'permission_justified_minutes',
        'excused_early_minutes',
        'overtime_minutes',
        'status',
        'is_manual',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'check_in_at' => 'datetime',
            'check_out_at' => 'datetime',
            'scheduled_start_at' => 'datetime',
            'scheduled_end_at' => 'datetime',
            'status' => AttendanceStatus::class,
            'is_manual' => 'boolean',
            'check_in_lat' => 'decimal:7',
            'check_in_lng' => 'decimal:7',
            'check_out_lat' => 'decimal:7',
            'check_out_lng' => 'decimal:7',
        ];
    }

    /**
     * Why this row looks the way it does: the last admin adjustment (late
     * justification, manual entry, approved rejected punch) or the note the
     * automatic absence job wrote. Shown in the attendance/absence report.
     */
    public function justificationReason(): string
    {
        if ($this->relationLoaded('adjustments')) {
            $reason = $this->adjustments
                ->sortByDesc(fn ($adjustment) => $adjustment->created_at?->getTimestamp() ?? 0)
                ->first()?->reason;

            if (is_string($reason) && trim($reason) !== '') {
                return trim($reason);
            }
        }

        return trim((string) ($this->notes ?? ''));
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function workLocation(): BelongsTo
    {
        return $this->belongsTo(WorkLocation::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(AttendanceEvent::class);
    }

    public function permissions(): HasMany
    {
        return $this->hasMany(AttendancePermission::class);
    }

    public function adjustments(): HasMany
    {
        return $this->hasMany(AttendanceAdjustment::class);
    }

    public function missedCheckoutRequest(): HasOne
    {
        return $this->hasOne(MissedCheckoutRequest::class, 'attendance_record_id');
    }

    public function scopeForDate(Builder $query, string $date): Builder
    {
        return $query->whereDate('work_date', $date);
    }

    public function getWorkedHoursAttribute(): float
    {
        return round($this->worked_minutes / 60, 2);
    }

    public function isOpen(): bool
    {
        return $this->check_in_at !== null && $this->check_out_at === null;
    }
}
