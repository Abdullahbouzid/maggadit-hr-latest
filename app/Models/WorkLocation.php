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
        'geofence_inset_m',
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
            'geofence_inset_m' => 'integer',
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
            return Geo::pointInPolygon($latitude, $longitude, $this->allowedPolygonPoints());
        }

        return $this->distanceTo($latitude, $longitude) <= $this->geofence_radius_m;
    }

    public function isPolygon(): bool
    {
        return in_array($this->geofence_type, ['polygon', 'drawn'], true);
    }

    public function isFreehand(): bool
    {
        return $this->geofence_type === 'drawn';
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
     * Margin (meters) kept between the drawn border and the area where a punch is accepted.
     */
    public function insetMeters(): float
    {
        $inset = $this->geofence_inset_m ?? (int) config('hr.attendance.default_polygon_inset_m', 15);

        return max(0.0, (float) $inset);
    }

    /**
     * The drawn polygon shrunk by the safety margin — this is what the server validates.
     *
     * @return array<int, array{0: float, 1: float}>
     */
    public function allowedPolygonPoints(): array
    {
        $outer = $this->polygonPoints();

        if (count($outer) < 3 || $this->insetMeters() <= 0) {
            return $outer;
        }

        $inner = Geo::insetPolygon($outer, $this->insetMeters());

        return count($inner) >= 3 ? $inner : $outer;
    }

    /**
     * Distance in meters from the point to the allowed area (0 when inside).
     */
    public function distanceToGeofence(float $latitude, float $longitude): float
    {
        if ($this->hasPolygon()) {
            return Geo::distanceToPolygonMeters($latitude, $longitude, $this->allowedPolygonPoints());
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
            'geofence_mode' => $this->hasPolygon() ? ($this->isFreehand() ? 'drawn' : 'polygon') : 'circle',
            'polygon' => $this->hasPolygon() ? $this->polygonPoints() : null,
            'allowed_polygon' => $this->hasPolygon() ? $this->allowedPolygonPoints() : null,
            'inset_m' => $this->hasPolygon() ? (int) round($this->insetMeters()) : 0,
            'max_accuracy_m' => (int) config('hr.attendance.max_accuracy_m', 100),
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
