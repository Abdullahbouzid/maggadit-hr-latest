<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\BulkDeletes;

use App\Models\Employee;
use App\Models\WorkLocation;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WorkLocationController extends Controller
{
    use BulkDeletes;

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
            'geofence_radius_m' => ['required', 'integer', 'min:1', 'max:5000'],
            'manager_id' => ['nullable', 'exists:employees,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'geofence_radius_m.required' => __('حدد نطاق السماح حول الموقع بالأمتار.'),
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $data['geofence_radius_m'] = (int) $data['geofence_radius_m'];

        return $data;
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('work-locations.delete'), 403);
        $deleted = 0;
        $skipped = 0;

        foreach ($this->bulkIds($request) as $id) {
            $location = WorkLocation::query()->find($id);
            if ($location === null || Employee::query()->where('work_location_id', $location->id)->exists() || $location->employees()->exists()) {
                $skipped++;
                continue;
            }
            $location->delete();
            AuditLogger::log('work-location.deleted', __('حذف موقع عمل: ').$location->name_ar, $location);
            $deleted++;
        }

        return redirect()->route('admin.locations.index')->with('status', $this->bulkSummary($deleted, $skipped));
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
