<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\BulkDeletes;

use App\Models\Department;
use App\Models\JobPosition;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class JobPositionController extends Controller
{
    use BulkDeletes;

    public function index(Request $request): View
    {
        $query = JobPosition::query()->with('department')->withCount('employees');

        if ($request->filled('department')) {
            $query->where('department_id', $request->integer('department'));
        }
        if ($request->filled('q')) {
            $query->where('title_ar', 'like', '%'.$request->string('q').'%');
        }

        return view('admin.job-positions.index', [
            'positions' => $query->orderBy('title_ar')->get(),
            'departments' => Department::query()->orderBy('name_ar')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.job-positions.create', [
            'departments' => Department::query()->orderBy('name_ar')->get(),
        ]);
    }

    public function show(JobPosition $position): View
    {
        return view('admin.job-positions.show', [
            'position' => $position->load('department'),
            'employees' => $position->employees()->with(['workLocation', 'department'])->orderBy('full_name_ar')->get(),
        ]);
    }

    public function edit(JobPosition $position): View
    {
        return view('admin.job-positions.edit', [
            'position' => $position,
            'departments' => Department::query()->orderBy('name_ar')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('job-positions.create'), 403);

        $position = JobPosition::query()->create($this->validated($request));

        AuditLogger::log('job-position.created', __('إضافة مسمى وظيفي: ').$position->title_ar, $position);

        return redirect()->route('admin.job-positions.show', $position)->with('status', __('تمت إضافة المسمى الوظيفي.'));
    }

    public function update(Request $request, JobPosition $position): RedirectResponse
    {
        abort_unless($request->user()->can('job-positions.update'), 403);

        $position->update($this->validated($request, $position));

        AuditLogger::log('job-position.updated', __('تعديل مسمى وظيفي: ').$position->title_ar, $position);

        return redirect()->route('admin.job-positions.show', $position)->with('status', __('تم تحديث المسمى الوظيفي.'));
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('job-positions.delete'), 403);
        $deleted = 0;
        $skipped = 0;

        foreach ($this->bulkIds($request) as $id) {
            $position = JobPosition::query()->find($id);
            if ($position === null || $position->employees()->exists()) {
                $skipped++;
                continue;
            }
            $position->delete();
            AuditLogger::log('job-position.deleted', __('حذف مسمى وظيفي: ').$position->title_ar);
            $deleted++;
        }

        return redirect()->route('admin.job-positions.index')->with('status', $this->bulkSummary($deleted, $skipped));
    }

    public function destroy(Request $request, JobPosition $position): RedirectResponse
    {
        abort_unless($request->user()->can('job-positions.delete'), 403);

        if ($position->employees()->exists()) {
            return back()->withErrors(['position' => __('لا يمكن حذف مسمى وظيفي مرتبط بموظفين.')]);
        }

        $position->delete();

        AuditLogger::log('job-position.deleted', __('حذف مسمى وظيفي: ').$position->title_ar);

        return redirect()->route('admin.job-positions.index')->with('status', __('تم حذف المسمى الوظيفي.'));
    }

    /**
     * Inline create used by the employee form "+" button.
     */
    public function quickStore(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('job-positions.create'), 403);

        $data = $request->validate([
            'name_ar' => ['required', 'string', 'max:100'],
            'name_en' => ['nullable', 'string', 'max:100'],
            'department_id' => ['nullable', 'exists:departments,id'],
        ]);

        $departmentId = $data['department_id'] ?? Department::query()->orderBy('name_ar')->value('id');

        if ($departmentId === null) {
            throw ValidationException::withMessages([
                'department_id' => __('أضف قسماً واحداً على الأقل قبل إنشاء مسمى وظيفي.'),
            ]);
        }

        $position = JobPosition::query()->create([
            'code' => $this->uniqueCode($data['name_en'] ?? $data['name_ar']),
            'title_ar' => $data['name_ar'],
            'title_en' => $data['name_en'] ?? null,
            'department_id' => $departmentId,
            'is_active' => true,
        ]);

        AuditLogger::log('job-position.created', __('إضافة مسمى وظيفي: ').$position->title_ar, $position);

        return response()->json(['id' => $position->id, 'name' => $position->title_ar]);
    }

    private function uniqueCode(string $seed): string
    {
        $base = Str::upper(Str::slug($seed, '-'));
        $base = $base === '' ? 'POS' : Str::limit($base, 12, '');
        $code = $base;
        $counter = 2;

        while (JobPosition::withTrashed()->where('code', $code)->exists()) {
            $code = Str::limit($base, 10, '').'-'.$counter++;
        }

        return $code;
    }

    private function validated(Request $request, ?JobPosition $position = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:job_positions,code,'.($position?->id ?? 'NULL')],
            'title_ar' => ['required', 'string', 'max:100'],
            'title_en' => ['nullable', 'string', 'max:100'],
            'department_id' => ['required', 'exists:departments,id'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active', true);

        return $data;
    }
}
