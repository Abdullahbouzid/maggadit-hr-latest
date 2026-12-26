<?php

namespace App\Models;

use App\Support\Geo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class WorkLocation extends Model
{
    use HasFactory;
    use \App\Models\Concerns\HasLocalizedName;
    use SoftDeletes;

    protected $fillable = [
        'code',
        'name_ar',
        'name_en',
        'city',
        'address',
        'latitude',
        'longitude',
        'geofence_radius_m',
        'phone',
        'manager_id',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'geofence_radius_m' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'manager_id');
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    public function assignedEmployees(): BelongsToMany
    {
        return $this->belongsToMany(Employee::class, 'employee_work_locations')
            ->withPivot(['is_primary', 'valid_from', 'valid_to'])
            ->withTimestamps();
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function hasCoordinates(): bool
    {
        return $this->latitude !== null && $this->longitude !== null;
    }

    /**
     * Distance in meters between the given point and this location's centre.
     */
    public function distanceTo(float $latitude, float $longitude): float
    {
        return Geo::distanceMeters((float) $this->latitude, (float) $this->longitude, $latitude, $longitude);
    }

    /**
     * Extra meters accepted around the circle so a 2–4 m centre stays usable
     * with the GPS accuracy reported by the device.
     */
    public function accuracySlackMeters(): float
    {
        return max(0.0, (float) config('hr.attendance.geofence_slack_m', 25));
    }

    public function containsPoint(float $latitude, float $longitude, float $slackMeters = 0.0): bool
    {
        return $this->distanceTo($latitude, $longitude) <= (float) $this->geofence_radius_m + max(0.0, $slackMeters);
    }

    /**
     * Distance in meters from the point to the allowed circle (0 when inside).
     */
    public function distanceToGeofence(float $latitude, float $longitude): float
    {
        return max(0.0, $this->distanceTo($latitude, $longitude) - (float) $this->geofence_radius_m);
    }

    /**
     * Geofence shape shared with the mobile app so it can block the punch
     * button before the request reaches the server.
     *
     * @return array<string, mixed>
     */
    public function geofencePayload(): array
    {
        return [
            'latitude' => (float) $this->latitude,
            'longitude' => (float) $this->longitude,
            'radius_m' => (int) $this->geofence_radius_m,
            'geofence_type' => 'circle',
            'accuracy_slack_m' => (int) round($this->accuracySlackMeters()),
            'max_accuracy_m' => (int) config('hr.attendance.max_accuracy_m', 100),
        ];
    }

    public function geofenceAreaSqm(): float
    {
        return M_PI * ((float) $this->geofence_radius_m) ** 2;
    }
}
