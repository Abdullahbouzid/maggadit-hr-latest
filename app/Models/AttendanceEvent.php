<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceEvent extends Model
{
    use HasFactory;

    protected $fillable = [
        'attendance_record_id',
        'employee_id',
        'work_location_id',
        'type',
        'event_at',
        'latitude',
        'longitude',
        'distance_m',
        'accuracy_m',
        'is_mock_location',
        'device',
        'ip',
        'result',
        'rejection_reason',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'event_at' => 'datetime',
            'is_mock_location' => 'boolean',
            'meta' => 'array',
        ];
    }

    public function record(): BelongsTo
    {
        return $this->belongsTo(AttendanceRecord::class, 'attendance_record_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function workLocation(): BelongsTo
    {
        return $this->belongsTo(WorkLocation::class);
    }
}
