<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class OfficialHoliday extends Model
{
    use HasFactory;
    use \App\Models\Concerns\HasLocalizedName;
    use SoftDeletes;

    protected $fillable = [
        'name_ar',
        'name_en',
        'start_date',
        'end_date',
        'type',
        'applies_to_all_locations',
        'repeats_annually',
        'notes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'applies_to_all_locations' => 'boolean',
            'repeats_annually' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function workLocations(): BelongsToMany
    {
        return $this->belongsToMany(WorkLocation::class, 'official_holiday_work_location');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function coversDate(string $date): bool
    {
        $target = substr($date, 5);

        if ($this->repeats_annually) {
            return $target >= $this->start_date->format('m-d') && $target <= $this->end_date->format('m-d');
        }

        return $date >= $this->start_date->toDateString() && $date <= $this->end_date->toDateString();
    }
}
