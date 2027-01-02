<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\BulkDeletes;

use App\Models\WorkSchedule;
use App\Models\WorkShift;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WorkShiftController extends Controller
{
    use BulkDeletes;

    public function create(Request $request): View
    {
        return view('admin.shifts.create', [
            'schedules' => WorkSchedule::query()->orderBy('name')->get(),
            'scheduleId' => $request->integer('schedule') ?: null,
        ]);
    }

    public function edit(WorkShift $shift): View
    {
        return view('admin.shifts.edit', [
            'shift' => $shift,
            'schedules' => WorkSchedule::query()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('work-shifts.create'), 403);

        $shift = WorkShift::query()->create($this->validated($request));

        AuditLogger::log('work-shift.created', __('إضافة نوع دوام: ').$shift->name, $shift);

        return redirect()->route('admin.schedules.show', $shift->work_schedule_id)->with('status', __('تمت إضافة نوع الدوام «').$shift->name.'».');
    }

    public function update(Request $request, WorkShift $shift): RedirectResponse
    {
        abort_unless($request->user()->can('work-shifts.update'), 403);

        $shift->update($this->validated($request, $shift));

        AuditLogger::log('work-shift.updated', __('تعديل نوع دوام: ').$shift->name, $shift);

        return redirect()->route('admin.schedules.show', $shift->work_schedule_id)->with('status', __('تم تحديث نوع الدوام.'));
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('work-shifts.delete'), 403);
        $deleted = 0;
        $skipped = 0;

        foreach ($this->bulkIds($request) as $id) {
            $shift = WorkShift::query()->find($id);
            if ($shift === null || $shift->assignments()->exists()) {
                $skipped++;
                continue;
            }
            $shift->delete();
            AuditLogger::log('work-shift.deleted', __('حذف نوع دوام: ').$shift->name);
            $deleted++;
        }

        return redirect()->route('admin.schedules.index')->with('status', $this->bulkSummary($deleted, $skipped));
    }

    public function destroy(Request $request, WorkShift $shift): RedirectResponse
    {
        abort_unless($request->user()->can('work-shifts.delete'), 403);

        if ($shift->assignments()->exists()) {
            return back()->withErrors(['shift' => __('لا يمكن حذف نوع دوام مسند لموظفين.')]);
        }

        $shift->delete();

        AuditLogger::log('work-shift.deleted', __('حذف نوع دوام: ').$shift->name);

        return redirect()->route('admin.schedules.show', $shift->work_schedule_id)->with('status', __('تم حذف نوع الدوام.'));
    }

    private function validated(Request $request, ?WorkShift $shift = null): array
    {
        $data = $request->validate([
            'work_schedule_id' => ['required', 'exists:work_schedules,id'],
            'name' => ['required', 'string', 'max:100'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
        ]);

        $data['crosses_midnight'] = $data['end_time'] <= $data['start_time'];
        $data['is_active'] = $request->boolean('is_active', true);

        return $data;
    }
}
