<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class LeaveAnnouncement extends Model
{
    use HasFactory;
    use SoftDeletes;

    public const TARGET_ALL = 'all';

    public const TARGET_DEPARTMENTS = 'departments';

    public const TARGET_EMPLOYEES = 'employees';

    protected $fillable = [
        'title_ar',
        'title_en',
        'body_ar',
        'body_en',
        'leave_type_id',
        'start_date',
        'end_date',
        'target_type',
        'marks_attendance',
        'as_holiday',
        'deducts_balance',
        'notify_employees',
        'created_by',
        'applied_at',
        'notified_at',
        'records_count',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'marks_attendance' => 'boolean',
            'as_holiday' => 'boolean',
            'deducts_balance' => 'boolean',
            'notify_employees' => 'boolean',
            'applied_at' => 'datetime',
            'notified_at' => 'datetime',
            'records_count' => 'integer',
        ];
    }

    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function departments(): BelongsToMany
    {
        return $this->belongsToMany(Department::class, 'leave_announcement_department');
    }

    public function employees(): BelongsToMany
    {
        return $this->belongsToMany(Employee::class, 'leave_announcement_employee');
    }

    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class);
    }

    public function scopeApplied(Builder $query): Builder
    {
        return $query->whereNotNull('applied_at');
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('end_date', '>=', now()->subDays(30)->toDateString());
    }

    public function getTitleAttribute(): string
    {
        return app()->getLocale() === 'en' && filled($this->title_en)
            ? $this->title_en
            : $this->title_ar;
    }

    public function getBodyAttribute(): ?string
    {
        return app()->getLocale() === 'en' && filled($this->body_en)
            ? $this->body_en
            : $this->body_ar;
    }

    public function daysCount(): int
    {
        return $this->start_date->diffInDays($this->end_date) + 1;
    }

    public function targetLabel(): string
    {
        return match ($this->target_type) {
            self::TARGET_DEPARTMENTS => __('أقسام محددة'),
            self::TARGET_EMPLOYEES => __('موظفون محددون'),
            default => __('جميع الموظفين'),
        };
    }

    /**
     * Whether the given employee is covered by this announcement's targeting rules.
     */
    public function targetsEmployee(Employee $employee): bool
    {
        return match ($this->target_type) {
            self::TARGET_DEPARTMENTS => $this->departments->contains('id', $employee->department_id),
            self::TARGET_EMPLOYEES => $this->employees->contains('id', $employee->id),
            default => true,
        };
    }
}
