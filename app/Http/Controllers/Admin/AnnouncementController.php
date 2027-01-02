<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\BulkDeletes;

use App\Http\Requests\LeaveAnnouncementRequest;
use App\Models\Department;
use App\Models\Employee;
use App\Models\LeaveAnnouncement;
use App\Models\LeaveType;
use App\Services\Audit\AuditLogger;
use App\Services\Leave\LeaveAnnouncementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AnnouncementController extends Controller
{
    use BulkDeletes;

    public function __construct(private readonly LeaveAnnouncementService $announcements) {}

    public function index(Request $request): View
    {
        $query = LeaveAnnouncement::query()->with('leaveType')->latest('start_date');

        if ($request->filled('q')) {
            $term = trim((string) $request->input('q'));
            $query->where(fn ($q) => $q->where('title_ar', 'like', "%{$term}%")->orWhere('title_en', 'like', "%{$term}%"));
        }

        if ($request->filled('target')) {
            $query->where('target_type', $request->input('target'));
        }

        return view('admin.announcements.index', [
            'announcements' => $query->paginate(15)->withQueryString(),
            'active' => LeaveAnnouncement::query()->visible()->orderBy('start_date')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        abort_unless($request->user()->can('announcements.create'), 403);

        return view('admin.announcements.create', $this->formData());
    }

    public function store(LeaveAnnouncementRequest $request): RedirectResponse
    {
        $announcement = DB::transaction(function () use ($request): LeaveAnnouncement {
            $announcement = LeaveAnnouncement::query()->create([
                ...$request->validated(),
                'created_by' => $request->user()->id,
            ]);

            $this->syncTargets($announcement, $request);

            return $announcement;
        });

        AuditLogger::log('leave-announcements.created', __('إنشاء إعلان إجازة: :title', ['title' => $announcement->title_ar]), $announcement);

        if ($announcement->marks_attendance) {
            $result = $this->announcements->apply($announcement, $request->user());

            return redirect()
                ->route('admin.announcements.show', $announcement)
                ->with('status', __('تم نشر الإعلان وتسجيل :count سجل حضور كإجازة لـ :employees موظفاً.', [
                    'count' => $result['created'],
                    'employees' => $result['employees'],
                ]));
        }

        $notified = $this->announcements->notifyTargets($announcement);

        return redirect()
            ->route('admin.announcements.show', $announcement)
            ->with('status', $announcement->notify_employees
                ? __('تم نشر الإعلان وإرسال إشعار خارجي لـ :count موظفاً.', ['count' => $notified])
                : __('تم نشر الإعلان.'));
    }

    public function show(LeaveAnnouncement $announcement): View
    {
        $announcement->load(['leaveType', 'departments', 'employees.department', 'creator']);

        return view('admin.announcements.show', [
            'announcement' => $announcement,
            'targets' => $this->announcements->targetEmployees($announcement),
            'records' => $announcement->attendanceRecords()->with('employee')->latest('work_date')->limit(50)->get(),
        ]);
    }

    public function edit(Request $request, LeaveAnnouncement $announcement): View
    {
        abort_unless($request->user()->can('announcements.update'), 403);

        $announcement->load(['departments', 'employees']);

        return view('admin.announcements.edit', [
            'announcement' => $announcement,
            ...$this->formData(),
        ]);
    }

    public function update(LeaveAnnouncementRequest $request, LeaveAnnouncement $announcement): RedirectResponse
    {
        DB::transaction(function () use ($request, $announcement): void {
            $announcement->update($request->validated());
            $this->syncTargets($announcement, $request);
        });

        AuditLogger::log('leave-announcements.updated', __('تعديل إعلان إجازة: :title', ['title' => $announcement->title_ar]), $announcement);

        return redirect()
            ->route('admin.announcements.show', $announcement)
            ->with('status', __('تم حفظ التعديلات. أعد التطبيق لتحديث سجلات الحضور.'));
    }

    public function apply(Request $request, LeaveAnnouncement $announcement): RedirectResponse
    {
        abort_unless($request->user()->can('announcements.update'), 403);

        $result = $this->announcements->apply($announcement, $request->user());

        return back()->with('status', __('تم التطبيق: :created سجل جديد، :skipped سجل موجود لم يُعدّل، لـ :employees موظفاً.', [
            'created' => $result['created'],
            'skipped' => $result['skipped'],
            'employees' => $result['employees'],
        ]));
    }

    public function revert(Request $request, LeaveAnnouncement $announcement): RedirectResponse
    {
        abort_unless($request->user()->can('announcements.update'), 403);

        $deleted = $this->announcements->revert($announcement);

        return back()->with('status', __('تم إلغاء التطبيق وحذف :count سجل حضور مولّد.', ['count' => $deleted]));
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('announcements.delete'), 403);
        $deleted = 0;
        $skipped = 0;

        foreach ($this->bulkIds($request) as $id) {
            $announcement = LeaveAnnouncement::query()->find($id);
            if ($announcement === null) {
                $skipped++;
                continue;
            }
            $announcement->attendanceRecords()->delete();
            $announcement->delete();
            AuditLogger::log('leave-announcements.deleted', __('حذف إعلان إجازة: :title', ['title' => $announcement->title_ar]), null);
            $deleted++;
        }

        return redirect()->route('admin.announcements.index')->with('status', $this->bulkSummary($deleted, $skipped));
    }

    public function destroy(Request $request, LeaveAnnouncement $announcement): RedirectResponse
    {
        abort_unless($request->user()->can('announcements.delete'), 403);

        $announcement->attendanceRecords()->delete();
        $announcement->delete();

        AuditLogger::log('leave-announcements.deleted', __('حذف إعلان إجازة: :title', ['title' => $announcement->title_ar]), null);

        return redirect()->route('admin.announcements.index')->with('status', __('تم حذف الإعلان وسجلاته المولّدة.'));
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(): array
    {
        return [
            'leaveTypes' => LeaveType::query()->active()->orderBy('sort_order')->get(),
            'departments' => Department::query()->orderBy('name_ar')->get(),
            'employees' => Employee::query()->active()->orderBy('full_name_ar')->get(),
        ];
    }

    private function syncTargets(LeaveAnnouncement $announcement, Request $request): void
    {
        $announcement->departments()->sync(
            $request->input('target_type') === LeaveAnnouncement::TARGET_DEPARTMENTS
                ? (array) $request->input('departments', [])
                : []
        );

        $announcement->employees()->sync(
            $request->input('target_type') === LeaveAnnouncement::TARGET_EMPLOYEES
                ? (array) $request->input('employees', [])
                : []
        );
    }
}
