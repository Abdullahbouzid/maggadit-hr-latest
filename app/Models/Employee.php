<?php

namespace App\Models;

use App\Enums\EmployeeStatus;
use App\Enums\EmploymentType;
use App\Enums\Gender;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'employee_number',
        'full_name_ar',
        'full_name_en',
        'phone',
        'email',
        'avatar_path',
        'gender',
        'birth_date',
        'hire_date',
        'department_id',
        'job_position_id',
        'work_location_id',
        'work_schedule_id',
        'manager_id',
        'employment_type',
        'daily_hours',
        'work_days',
        'start_time',
        'end_time',
        'grace_minutes',
        'status',
        'termination_date',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'gender' => Gender::class,
            'employment_type' => EmploymentType::class,
            'status' => EmployeeStatus::class,
            'birth_date' => 'date',
            'hire_date' => 'date',
            'termination_date' => 'date',
            'daily_hours' => 'decimal:2',
            'work_days' => 'array',
            'grace_minutes' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function jobPosition(): BelongsTo
    {
        return $this->belongsTo(JobPosition::class);
    }

    public function workLocation(): BelongsTo
    {
        return $this->belongsTo(WorkLocation::class);
    }

    public function scheduleAssignments(): HasMany
    {
        return $this->hasMany(EmployeeScheduleAssignment::class);
    }

    public function workSchedule(): BelongsTo
    {
        return $this->belongsTo(WorkSchedule::class);
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(self::class, 'manager_id');
    }

    public function subordinates(): HasMany
    {
        return $this->hasMany(self::class, 'manager_id');
    }

    public function locations(): BelongsToMany
    {
        return $this->belongsToMany(WorkLocation::class, 'employee_work_locations')
            ->withPivot(['is_primary', 'valid_from', 'valid_to'])
            ->withTimestamps();
    }

    public function transfers(): HasMany
    {
        return $this->hasMany(EmployeeTransfer::class);
    }

    public function shiftAssignments(): HasMany
    {
        return $this->hasMany(EmployeeShiftAssignment::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', EmployeeStatus::Active);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term): void {
            $q->where('employee_number', 'like', "%{$term}%")
                ->orWhere('full_name_ar', 'like', "%{$term}%")
                ->orWhere('full_name_en', 'like', "%{$term}%")
                ->orWhere('phone', 'like', "%{$term}%");
        });
    }

    public function isActive(): bool
    {
        return $this->status === EmployeeStatus::Active;
    }

    public function getFullNameAttribute(): string
    {
        return \App\Support\Locale::pick($this->full_name_en, $this->full_name_ar);
    }
}
