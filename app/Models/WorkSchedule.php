<?php

namespace App\Models;

use App\Enums\WorkScheduleType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class WorkSchedule extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'name_en',
        'type',
        'daily_hours',
        'work_days',
        'start_time',
        'end_time',
        'grace_minutes',
        'break_minutes',
        'punch_in_from',
        'punch_in_to',
        'punch_out_from',
        'punch_out_to',
        'early_leave_grace_minutes',
        'overtime_minimum_minutes',
        'crosses_midnight',
        'notes',
        'is_default',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'type' => WorkScheduleType::class,
            'daily_hours' => 'decimal:2',
            'work_days' => 'array',
            'grace_minutes' => 'integer',
            'break_minutes' => 'integer',
            'early_leave_grace_minutes' => 'integer',
            'overtime_minimum_minutes' => 'integer',
            'crosses_midnight' => 'boolean',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function shifts(): HasMany
    {
        return $this->hasMany(WorkShift::class);
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    public function days(): HasMany
    {
        return $this->hasMany(WorkScheduleDay::class)->orderBy('weekday');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(EmployeeScheduleAssignment::class);
    }

    /**
     * Human readable summary of the weekly rule, e.g. "الأحد – الخميس · 08:00 – 16:00".
     */
    public function weeklySummary(): string
    {
        $names = [__('الأحد'), __('الإثنين'), __('الثلاثاء'), __('الأربعاء'), __('الخميس'), __('الجمعة'), __('السبت')];

        $workingDays = $this->relationLoaded('days')
            ? $this->days->where('is_working_day', true)
            : $this->days()->where('is_working_day', true)->get();

        if ($workingDays->isEmpty()) {
            return __('بدون أيام عمل');
        }

        $times = $workingDays
            ->map(fn (WorkScheduleDay $day) => substr((string) ($day->start_time ?? $this->start_time), 0, 5).' – '.substr((string) ($day->end_time ?? $this->end_time), 0, 5))
            ->unique();

        // where('is_working_day') keeps the original relation keys, so reindex before positional access.
        $dayLabels = array_values($workingDays->map(fn (WorkScheduleDay $day) => $names[(int) $day->weekday] ?? (string) $day->weekday)->all());
        $label = count($dayLabels) > 1
            ? $dayLabels[0].' – '.$dayLabels[count($dayLabels) - 1].' ('.count($dayLabels).__(' أيام)')
            : $dayLabels[0];

        return $times->count() === 1
            ? $label.' · '.$times->first()
            : $label.__(' · أوقات متغيّرة');
    }

    /**
     * Weekdays (0 = Sunday ... 6 = Saturday) marked as working days.
     * Friday/Saturday are ordinary weekdays here — nothing is hardcoded as weekend.
     *
     * @return array<int, int>
     */
    protected function workingDays(): Attribute
    {
        return Attribute::get(function (): array {
            $days = $this->relationLoaded('days') ? $this->days : $this->days()->get();

            $enabled = $days
                ->where('is_working_day', true)
                ->pluck('weekday')
                ->map(fn ($weekday): int => (int) $weekday)
                ->sort()
                ->values()
                ->all();

            if ($enabled !== []) {
                return $enabled;
            }

            $fallback = $this->work_days ?: config('hr.attendance.default_work_days', [0, 1, 2, 3, 4]);

            return array_values(array_map('intval', (array) $fallback));
        });
    }

    public function isWorkingDay(int $weekday): bool
    {
        return in_array($weekday, $this->working_days, true);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public static function default(): ?self
    {
        return static::query()->where('is_default', true)->first()
            ?? static::query()->active()->first();
    }
}
