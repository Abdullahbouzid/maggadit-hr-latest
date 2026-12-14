<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkScheduleDay extends Model
{
    use HasFactory;

    protected $fillable = [
        'work_schedule_id',
        'weekday',
        'is_working_day',
        'start_time',
        'end_time',
        'grace_minutes',
        'break_minutes',
        'crosses_midnight',
        'punch_in_from',
        'punch_in_to',
        'punch_out_from',
        'punch_out_to',
    ];

    protected function casts(): array
    {
        return [
            'weekday' => 'integer',
            'is_working_day' => 'boolean',
            'grace_minutes' => 'integer',
            'break_minutes' => 'integer',
            'crosses_midnight' => 'boolean',
        ];
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(WorkSchedule::class, 'work_schedule_id');
    }
}
