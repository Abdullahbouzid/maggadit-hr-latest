<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\BulkDeletes;

use App\Models\AttendancePermissionType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AttendancePermissionTypeController extends Controller
{
    use BulkDeletes;

    public function index(Request $request): View
    {
        abort_unless($request->user()->can('permission-types.view'), 403);

        return view('admin.permission-types.index', [
            'types' => AttendancePermissionType::query()->orderBy('sort_order')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        abort_unless($request->user()->can('permission-types.create'), 403);

        return view('admin.permission-types.create');
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('permission-types.create'), 403);

        $type = AttendancePermissionType::query()->create($this->validated($request));

        return redirect()->route('admin.permission-types.show', $type)->with('status', __('تمت إضافة نوع الإذن.'));
    }

    public function show(AttendancePermissionType $permissionType): View
    {
        abort_unless(request()->user()->can('permission-types.view'), 403);

        return view('admin.permission-types.show', [
            'type' => $permissionType,
            'requests' => $permissionType->permissions()->with('employee')->latest('work_date')->limit(10)->get(),
        ]);
    }

    public function edit(Request $request, AttendancePermissionType $permissionType): View
    {
        abort_unless($request->user()->can('permission-types.update'), 403);

        return view('admin.permission-types.edit', ['type' => $permissionType]);
    }

    public function update(Request $request, AttendancePermissionType $permissionType): RedirectResponse
    {
        abort_unless($request->user()->can('permission-types.update'), 403);

        $permissionType->update($this->validated($request, $permissionType));

        return redirect()->route('admin.permission-types.show', $permissionType)->with('status', __('تم تحديث نوع الإذن.'));
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('permission-types.delete'), 403);
        $deleted = 0;
        $skipped = 0;

        foreach ($this->bulkIds($request) as $id) {
            $type = AttendancePermissionType::query()->find($id);
            if ($type === null || $type->permissions()->exists()) {
                $skipped++;
                continue;
            }
            $type->delete();
            $deleted++;
        }

        return redirect()->route('admin.permission-types.index')->with('status', $this->bulkSummary($deleted, $skipped));
    }

    public function destroy(Request $request, AttendancePermissionType $permissionType): RedirectResponse
    {
        abort_unless($request->user()->can('permission-types.delete'), 403);

        if ($permissionType->permissions()->exists()) {
            return back()->withErrors(['type' => __('لا يمكن حذف نوع إذن له طلبات مسجلة. أوقفه بدلاً من حذفه.')]);
        }

        $permissionType->delete();

        return redirect()->route('admin.permission-types.index')->with('status', __('تم حذف نوع الإذن.'));
    }

    private function validated(Request $request, ?AttendancePermissionType $type = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', Rule::unique('attendance_permission_types', 'code')->ignore($type?->id)],
            'name_ar' => ['required', 'string', 'max:255'],
            'name_en' => ['nullable', 'string', 'max:255'],
            'category' => ['required', 'in:late_arrival,early_leave,mid_day,official_duty,remote_work,personal,other'],
            'max_minutes_per_request' => ['nullable', 'integer', 'min:5', 'max:1440'],
            'max_per_month' => ['nullable', 'integer', 'min:1', 'max:31'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        foreach (['requires_approval', 'requires_document', 'counts_as_work', 'is_active'] as $flag) {
            $data[$flag] = $request->boolean($flag);
        }

        return $data;
    }
}
