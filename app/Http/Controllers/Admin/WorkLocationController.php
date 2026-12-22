<?php

namespace App\Http\Controllers\Admin;

use App\Models\Employee;
use App\Models\WorkLocation;
use App\Services\Audit\AuditLogger;
use App\Support\Geo;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WorkLocationController extends Controller
{
    public function index(Request $request): View
    {
        return view('admin.locations.index', [
            'locations' => WorkLocation::query()->withCount('employees')->orderBy('name_ar')->get(),
            'managers' => Employee::query()->active()->orderBy('full_name_ar')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.locations.create', [
            'managers' => Employee::query()->active()->orderBy('full_name_ar')->get(),
        ]);
    }

    public function edit(WorkLocation $location): View
    {
        return view('admin.locations.edit', [
            'location' => $location,
            'managers' => Employee::query()->active()->orderBy('full_name_ar')->get(),
        ]);
    }

    public function show(WorkLocation $location): View
    {
        $location->load('manager');
        $location->loadCount('employees');

        return view('admin.locations.show', [
            'location' => $location,
            'employees' => $location->employees()->with(['department', 'jobPosition'])->orderBy('full_name_ar')->get(),
            'mapLocations' => collect([$location]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('work-locations.create'), 403);

        $location = WorkLocation::query()->create($this->validated($request));

        return redirect()->route('admin.locations.show', $location)->with('status', __('تمت إضافة موقع العمل.'));
    }

    public function update(Request $request, WorkLocation $location): RedirectResponse
    {
        abort_unless($request->user()->can('work-locations.update'), 403);

        $location->update($this->validated($request));

        return redirect()->route('admin.locations.show', $location)->with('status', __('تم تحديث موقع العمل.'));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:work_locations,code,'.($request->route('location')?->id ?? 'NULL')],
            'name_ar' => ['required', 'string', 'max:255'],
            'name_en' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'geofence_type' => ['nullable', 'in:circle,polygon,drawn'],
            'geofence_radius_m' => ['nullable', 'integer', 'min:10', 'max:5000'],
            'geofence_inset_m' => ['nullable', 'integer', 'min:0', 'max:200'],
            'geofence_polygon' => ['nullable', 'string'],
            'manager_id' => ['nullable', 'exists:employees,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $type = $data['geofence_type'] ?? 'circle';

        if (in_array($type, ['polygon', 'drawn'], true)) {
            $points = $this->polygonFromRequest($request);
            $data['geofence_polygon'] = $points;

            [$lat, $lng] = Geo::centroid($points);
            $data['latitude'] = round($lat, 7);
            $data['longitude'] = round($lng, 7);
            $data['geofence_radius_m'] = $this->boundingRadius($points, $lat, $lng);
        } else {
            $data['geofence_type'] = 'circle';
            $data['geofence_polygon'] = null;
            $data['geofence_radius_m'] = (int) ($data['geofence_radius_m'] ?? 100);
        }

        return $data;
    }

    /**
     * @return array<int, array{0: float, 1: float}>
     */
    private function polygonFromRequest(Request $request): array
    {
        $decoded = json_decode((string) $request->input('geofence_polygon', '[]'), true);

        if (! is_array($decoded)) {
            throw ValidationException::withMessages([
                'geofence_polygon' => __('تعذّر قراءة رسم النطاق. أعد رسم المضلع على الخريطة.'),
            ]);
        }

        $points = [];
        foreach ($decoded as $pair) {
            if (! is_array($pair) || count($pair) < 2) {
                continue;
            }

            $lat = (float) $pair[0];
            $lng = (float) $pair[1];

            if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
                continue;
            }

            $points[] = [round($lat, 7), round($lng, 7)];
        }

        if (count($points) < 3) {
            throw ValidationException::withMessages([
                'geofence_polygon' => __('ارسم ثلاثة رؤوس على الأقل لتحديد النطاق بالمضلع.'),
            ]);
        }

        return $points;
    }

    /**
     * Radius of the smallest circle around the centroid that covers every vertex.
     *
     * @param  array<int, array{0: float, 1: float}>  $points
     */
    private function boundingRadius(array $points, float $lat, float $lng): int
    {
        $max = 0.0;
        foreach ($points as $point) {
            $max = max($max, Geo::distanceMeters($lat, $lng, $point[0], $point[1]));
        }

        return max(10, (int) ceil($max));
    }

    public function destroy(Request $request, WorkLocation $location): RedirectResponse
    {
        abort_unless($request->user()->can('work-locations.delete'), 403);

        if (Employee::query()->where('work_location_id', $location->id)->exists() || $location->employees()->exists()) {
            return back()->withErrors(['location' => __('لا يمكن حذف موقع عمل مرتبط بموظفين. انقل الموظفين إلى موقع آخر أولاً.')]);
        }

        $location->delete();

        AuditLogger::log('work-location.deleted', __('حذف موقع عمل: ').$location->name_ar, $location);

        return redirect()->route('admin.locations.index')->with('status', __('تم حذف موقع العمل.'));
    }
}
