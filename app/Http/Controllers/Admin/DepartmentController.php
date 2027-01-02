<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\BulkDeletes;

use App\Models\Department;
use App\Models\Employee;
use App\Models\JobPosition;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    use BulkDeletes;

    public function index(Request $request): View
    {
        $departments = Department::query()
            ->with(['manager', 'children.manager'])
            ->withCount(['employees', 'positions'])
            ->orderBy('name_ar')
            ->get();

        return view('admin.departments.index', [
            'departments' => $departments,
            'roots' => $departments->whereNull('parent_id')->values(),
            'positions' => JobPosition::query()->with('department')->withCount('employees')->orderBy('title_ar')->get(),
            'totalEmployees' => Employee::query()->count(),
            'managers' => Employee::query()->orderBy('full_name_ar')->get(['id', 'full_name_ar', 'employee_number']),
        ]);
    }

    public function create(): View
    {
        return view('admin.departments.create', $this->formData());
    }

    public function edit(Department $department): View
    {
        return view('admin.departments.edit', $this->formData($department) + ['department' => $department]);
    }

    public function show(Department $department): View
    {
        $department->load(['manager', 'parent', 'children.manager']);

        return view('admin.departments.show', [
            'department' => $department,
            'employees' => $department->employees()->with(['jobPosition', 'workLocation'])->orderBy('full_name_ar')->get(),
            'positions' => $department->positions()->withCount('employees')->orderBy('title_ar')->get(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(?Department $department = null): array
    {
        return [
            'department' => $department,
            'departments' => Department::query()
                ->when($department, fn ($q) => $q->whereKeyNot($department->id))
                ->orderBy('name_ar')
                ->get(),
            'managers' => Employee::query()->orderBy('full_name_ar')->get(['id', 'full_name_ar', 'employee_number']),
        ];
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('departments.create'), 403);

        $department = Department::query()->create($this->validated($request));

        AuditLogger::log('department.created', __('إضافة قسم: ').$department->name_ar, $department);

        return redirect()->route('admin.departments.index')->with('status', __('تمت إضافة القسم إلى الهيكل التنظيمي.'));
    }

    /**
     * Inline create used by the employee form "+" buttons.
     */
    public function quickStore(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('departments.create'), 403);

        $data = $request->validate([
            'name_ar' => ['required', 'string', 'max:255'],
            'name_en' => ['nullable', 'string', 'max:255'],
        ]);

        $department = Department::query()->create([
            'code' => $this->uniqueCode($data['name_en'] ?? $data['name_ar']),
            'name_ar' => $data['name_ar'],
            'name_en' => $data['name_en'] ?? null,
            'is_active' => true,
        ]);

        AuditLogger::log('department.created', __('إضافة قسم: ').$department->name_ar, $department);

        return response()->json(['id' => $department->id, 'name' => $department->name_ar]);
    }

    private function uniqueCode(string $seed): string
    {
        $base = Str::upper(Str::slug($seed, '-'));
        $base = $base === '' ? 'DEP' : Str::limit($base, 12, '');
        $code = $base;
        $counter = 2;

        while (Department::withTrashed()->where('code', $code)->exists()) {
            $code = Str::limit($base, 10, '').'-'.$counter++;
        }

        return $code;
    }

    public function update(Request $request, Department $department): RedirectResponse
    {
        abort_unless($request->user()->can('departments.update'), 403);

        $department->update($this->validated($request, $department));

        AuditLogger::log('department.updated', __('تعديل قسم: ').$department->name_ar, $department);

        return redirect()->route('admin.departments.index')->with('status', __('تم تحديث بيانات القسم.'));
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('departments.delete'), 403);
        $deleted = 0;
        $skipped = 0;

        foreach ($this->bulkIds($request) as $id) {
            $department = Department::query()->find($id);
            if ($department === null || $department->employees()->exists() || $department->children()->exists() || $department->positions()->whereHas('employees')->exists()) {
                $skipped++;
                continue;
            }
            $name = $department->name_ar;
            $positions = $department->positions()->count();
            DB::transaction(function () use ($department): void {
                $department->positions()->delete();
                $department->delete();
            });
            AuditLogger::log('department.deleted', __('حذف قسم: ').$name, null, ['positions_deleted' => $positions]);
            $deleted++;
        }

        return redirect()->route('admin.departments.index')->with('status', $this->bulkSummary($deleted, $skipped));
    }

    public function destroy(Request $request, Department $department): RedirectResponse
    {
        abort_unless($request->user()->can('departments.delete'), 403);

        if ($department->employees()->exists()) {
            return back()->withErrors(['department' => __('لا يمكن حذف قسم يحتوي على موظفين. انقل الموظفين إلى قسم آخر أولاً.')]);
        }

        if ($department->children()->exists()) {
            return back()->withErrors(['department' => __('لا يمكن حذف قسم يحتوي على أقسام فرعية. احذف الأقسام الفرعية أولاً.')]);
        }

        if ($department->positions()->whereHas('employees')->exists()) {
            return back()->withErrors(['department' => __('لا يمكن حذف قسم يحتوي على مسميات وظيفية مرتبطة بموظفين.')]);
        }

        $name = $department->name_ar;
        $positions = $department->positions()->count();

        DB::transaction(function () use ($department): void {
            $department->positions()->delete();
            $department->delete();
        });

        AuditLogger::log('department.deleted', __('حذف قسم: ').$name, null, ['positions_deleted' => $positions]);

        return redirect()->route('admin.departments.index')
            ->with('status', $positions > 0
                ? __('تم حذف القسم ومسمياته الوظيفية الفارغة (') .$positions. __(' مسمى).')
                : __('تم حذف القسم.'));
    }

    private function validated(Request $request, ?Department $department = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:departments,code,'.($department?->id ?? 'NULL')],
            'name_ar' => ['required', 'string', 'max:100'],
            'name_en' => ['nullable', 'string', 'max:100'],
            'parent_id' => ['nullable', 'exists:departments,id', 'not_in:'.($department?->id ?? 0)],
            'manager_id' => ['nullable', 'exists:employees,id'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active', true);

        return $data;
    }
}
