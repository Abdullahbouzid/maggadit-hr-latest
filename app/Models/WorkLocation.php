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
        'geofence_type',
        'geofence_polygon',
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
            'geofence_polygon' => 'array',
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
     * Distance in meters between the given point and this location.
     */
    public function distanceTo(float $latitude, float $longitude): float
    {
        return Geo::distanceMeters((float) $this->latitude, (float) $this->longitude, $latitude, $longitude);
    }

    public function containsPoint(float $latitude, float $longitude): bool
    {
        if ($this->hasPolygon()) {
            return Geo::pointInPolygon($latitude, $longitude, $this->polygonPoints());
        }

        return $this->distanceTo($latitude, $longitude) <= $this->geofence_radius_m;
    }

    public function isPolygon(): bool
    {
        return $this->geofence_type === 'polygon';
    }

    /**
     * @return array<int, array{0: float, 1: float}>
     */
    public function polygonPoints(): array
    {
        $polygon = $this->geofence_polygon;

        if (! is_array($polygon)) {
            return [];
        }

        return array_values(array_filter(array_map(
            fn ($pair): ?array => is_array($pair) && count($pair) >= 2 && is_numeric($pair[0]) && is_numeric($pair[1])
                ? [(float) $pair[0], (float) $pair[1]]
                : null,
            $polygon,
        )));
    }

    public function hasPolygon(): bool
    {
        return $this->isPolygon() && count($this->polygonPoints()) >= 3;
    }

    /**
     * Distance in meters from the point to the allowed area (0 when inside).
     */
    public function distanceToGeofence(float $latitude, float $longitude): float
    {
        if ($this->hasPolygon()) {
            return Geo::distanceToPolygonMeters($latitude, $longitude, $this->polygonPoints());
        }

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
            'geofence_type' => $this->hasPolygon() ? 'polygon' : 'circle',
            'polygon' => $this->hasPolygon() ? $this->polygonPoints() : null,
        ];
    }

    public function geofenceAreaSqm(): float
    {
        if ($this->hasPolygon()) {
            return Geo::polygonAreaSqm($this->polygonPoints());
        }

        return M_PI * ((float) $this->geofence_radius_m) ** 2;
    }
}
