<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\BulkDeletes;

use App\Models\OfficialHoliday;
use App\Models\WorkLocation;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HolidayController extends Controller
{
    use BulkDeletes;

    public function index(Request $request): View
    {
        return view('admin.holidays.index', [
            'holidays' => OfficialHoliday::query()->with('workLocations')->orderByDesc('start_date')->get(),
            'locations' => WorkLocation::query()->orderBy('name_ar')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.holidays.create', [
            'locations' => WorkLocation::query()->orderBy('name_ar')->get(),
        ]);
    }

    public function edit(OfficialHoliday $holiday): View
    {
        return view('admin.holidays.edit', [
            'holiday' => $holiday->load('workLocations'),
            'locations' => WorkLocation::query()->orderBy('name_ar')->get(),
        ]);
    }

    public function show(OfficialHoliday $holiday): View
    {
        return view('admin.holidays.show', [
            'holiday' => $holiday->load('workLocations'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('holidays.create'), 403);

        $holiday = OfficialHoliday::query()->create($this->validated($request));
        $this->syncLocations($holiday, $request);

        return redirect()->route('admin.holidays.show', $holiday)->with('status', __('تمت إضافة العطلة الرسمية.'));
    }

    public function update(Request $request, OfficialHoliday $holiday): RedirectResponse
    {
        abort_unless($request->user()->can('holidays.update'), 403);

        $holiday->update($this->validated($request));
        $this->syncLocations($holiday, $request);

        return redirect()->route('admin.holidays.show', $holiday)->with('status', __('تم تحديث العطلة الرسمية.'));
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name_ar' => ['required', 'string', 'max:255'],
            'name_en' => ['nullable', 'string', 'max:255'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'type' => ['required', 'in:public,religious,national,company'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $data['applies_to_all_locations'] = $request->boolean('applies_to_all_locations');
        $data['repeats_annually'] = $request->boolean('repeats_annually');
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    private function syncLocations(OfficialHoliday $holiday, Request $request): void
    {
        $holiday->workLocations()->sync(
            $holiday->applies_to_all_locations ? [] : $request->input('locations', [])
        );
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('holidays.delete'), 403);
        $deleted = 0;
        $skipped = 0;

        foreach ($this->bulkIds($request) as $id) {
            $holiday = OfficialHoliday::query()->find($id);
            if ($holiday === null) {
                $skipped++;
                continue;
            }
            $holiday->delete();
            AuditLogger::log('holiday.deleted', __('حذف عطلة رسمية: ').$holiday->name_ar, $holiday);
            $deleted++;
        }

        return redirect()->route('admin.holidays.index')->with('status', $this->bulkSummary($deleted, $skipped));
    }

    public function destroy(Request $request, OfficialHoliday $holiday): RedirectResponse
    {
        abort_unless($request->user()->can('holidays.delete'), 403);

        $holiday->delete();

        AuditLogger::log('holiday.deleted', __('حذف عطلة رسمية: ').$holiday->name_ar, $holiday);

        return redirect()->route('admin.holidays.index')->with('status', __('تم حذف العطلة الرسمية.'));
    }
}
