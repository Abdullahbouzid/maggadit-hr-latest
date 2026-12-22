<?php

namespace App\Models;

use App\Enums\PermissionStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

class AttendancePermission extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'employee_id',
        'attendance_permission_type_id',
        'work_date',
        'from_time',
        'to_time',
        'minutes',
        'reason',
        'attachment_path',
        'status',
        'decided_by',
        'decided_at',
        'decision_note',
        'attendance_record_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'minutes' => 'integer',
            'status' => PermissionStatus::class,
            'decided_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function type(): BelongsTo
    {
        return $this->belongsTo(AttendancePermissionType::class, 'attendance_permission_type_id');
    }

    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function record(): BelongsTo
    {
        return $this->belongsTo(AttendanceRecord::class, 'attendance_record_id');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', PermissionStatus::Pending->value);
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', PermissionStatus::Approved->value);
    }

    /**
     * Absolute start/end of the permission window on its work date.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public function window(): array
    {
        $date = $this->work_date->toDateString();

        $from = Carbon::parse($date.' '.substr((string) $this->from_time, 0, 5));
        $to = Carbon::parse($date.' '.substr((string) $this->to_time, 0, 5));

        if ($to->lessThanOrEqualTo($from)) {
            $to->addDay();
        }

        return [$from, $to];
    }

    public function windowLabel(): string
    {
        return substr((string) $this->from_time, 0, 5).' - '.substr((string) $this->to_time, 0, 5);
    }

    public function isPending(): bool
    {
        return $this->status === PermissionStatus::Pending;
    }

    public function isApproved(): bool
    {
        return $this->status === PermissionStatus::Approved;
    }
}
