<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\BulkDeletes;

use App\Enums\AttendanceStatus;
use App\Models\AttendanceAdjustment;
use App\Models\AttendanceEvent;
use App\Models\AttendanceRecord;
use App\Models\Department;
use App\Models\Employee;
use App\Models\WorkLocation;
use App\Services\Attendance\AttendanceService;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    use BulkDeletes;

    public function index(Request $request, AttendanceService $attendance): View
    {
        $attendance->markTodaysAbsences();

        $query = AttendanceRecord::query()->with(['employee.department', 'workLocation']);

        if ($request->filled('from')) {
            $query->whereDate('work_date', '>=', $request->date('from'));
        }
        if ($request->filled('to')) {
            $query->whereDate('work_date', '<=', $request->date('to'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }
        if ($request->filled('location')) {
            $query->where('work_location_id', $request->integer('location'));
        }
        if ($request->filled('department')) {
            $query->whereHas('employee', fn ($q) => $q->where('department_id', $request->integer('department')));
        }
        if ($request->filled('q')) {
            $term = $request->string('q');
            $query->whereHas('employee', fn ($q) => $q->search($term));
        }

        $records = $query->orderByDesc('work_date')->orderByDesc('check_in_at')->paginate(15)->withQueryString();

        return view('admin.attendance.index', [
            'records' => $records,
            'locations' => WorkLocation::query()->orderBy('name_ar')->get(),
            'departments' => Department::query()->orderBy('name_ar')->get(),
            'statuses' => AttendanceStatus::cases(),
            'totals' => [
                'worked' => round((clone $query)->sum('worked_minutes') / 60, 1),
                'late' => (int) (clone $query)->sum('late_minutes'),
                'overtime' => (int) (clone $query)->sum('overtime_minutes'),
            ],
        ]);
    }

    public function show(AttendanceRecord $record): View
    {
        return view('admin.attendance.show', [
            'record' => $record->load(['employee.department', 'employee.workLocation', 'workLocation']),
            'events' => AttendanceEvent::query()->where('attendance_record_id', $record->id)->latest()->get(),
            'adjustments' => AttendanceAdjustment::query()->with('adjustedBy')->where('attendance_record_id', $record->id)->latest()->get(),
        ]);
    }

    public function justifyForm(AttendanceRecord $record): View
    {
        $this->authorizeJustification(request()->user());

        return view('admin.attendance.justify', ['record' => $record->load('employee')]);
    }

    public function justify(Request $request, AttendanceRecord $record): RedirectResponse
    {
        $this->authorizeJustification($request->user());

        $data = $request->validate([
            'minutes' => ['required', 'integer', 'min:1', 'max:1440'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        app(AttendanceService::class)->justifyLate($record, (int) $data['minutes'], $data['reason'], $request->user());

        return redirect()
            ->route('admin.attendance.show', $record)
            ->with('status', __('تم تبرير ').$data['minutes'].__(' دقيقة تأخير للموظف.'));
    }

    private function authorizeJustification(?\App\Models\User $user): void
    {
        abort_unless(
            $user !== null && ($user->can('attendance.update') || $user->can('attendance.approve')),
            403,
        );
    }

    public function markAbsences(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('attendance.create'), 403);

        $created = app(AttendanceService::class)->markAbsences(now());

        return redirect()
            ->route('admin.attendance.index')
            ->with('status', $created > 0
                ? __('تم تسجيل ').$created.__(' حالة غياب لليوم.')
                : __('لا توجد حالات غياب جديدة اليوم.'));
    }

    public function review(Request $request): View
    {
        $result = $request->string('result')->toString() === 'approved' ? 'approved' : 'rejected';

        // Only the first attempt of each employee / punch type / day is kept for review.
        $firstAttemptIds = AttendanceEvent::query()
            ->selectRaw('MIN(id)')
            ->where('result', $result)
            ->groupBy('employee_id', 'type', DB::raw('DATE(event_at)'));

        $events = AttendanceEvent::query()
            ->with(['employee', 'workLocation', 'record'])
            ->where('result', $result)
            ->whereIn('id', $firstAttemptIds)
            ->when($request->filled('reason'), fn ($q) => $q->where('rejection_reason', $request->string('reason')))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.attendance.review', [
            'events' => $events,
            'result' => $result,
            'reasons' => AttendanceEvent::query()
                ->where('result', 'rejected')
                ->distinct()
                ->pluck('rejection_reason')
                ->filter()
                ->values(),
            'rejectedCount' => AttendanceEvent::query()->where('result', 'rejected')->count(),
            'approvedCount' => AttendanceEvent::query()->where('result', 'approved')->count(),
        ]);
    }

    public function approveEvent(Request $request, AttendanceEvent $event, AttendanceService $attendance): RedirectResponse
    {
        abort_unless($request->user()->can('attendance.approve'), 403);

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'reason.required' => __('سبب الموافقة مطلوب لتوثيق الاعتماد.'),
            'reason.min' => __('اكتب سبباً واضحاً للموافقة (5 أحرف على الأقل).'),
        ]);

        try {
            $attendance->approveRejectedEvent($event, $data['reason'], $request->user());
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['reason' => $e->getMessage()]);
        }

        return redirect()
            ->route('admin.attendance.review')
            ->with('status', __('تم اعتماد المحاولة وتسجيلها في حضور الموظف مع توثيق سبب الموافقة.'));
    }

    public function create(): View
    {
        return view('admin.attendance.create', [
            'employees' => Employee::query()->active()->orderBy('full_name_ar')->get(),
            'locations' => WorkLocation::query()->orderBy('name_ar')->get(),
            'statuses' => AttendanceStatus::cases(),
        ]);
    }

    public function store(Request $request, AttendanceService $attendance): RedirectResponse
    {
        $data = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'work_date' => ['required', 'date'],
            'check_in_at' => ['nullable', 'date'],
            'check_out_at' => ['nullable', 'date', 'after_or_equal:check_in_at'],
            'work_location_id' => ['nullable', 'exists:work_locations,id'],
            'status' => ['required', 'string'],
            'notes' => ['required', 'string', 'max:1000'],
        ]);

        $employee = Employee::query()->findOrFail($data['employee_id']);

        $record = $attendance->recordManual($employee, $data, $request->user());

        AuditLogger::log(
            'attendance.manual',
            __('تسجيل حضور يدوي للموظف ').$employee->full_name_ar,
            $record,
            ['reason' => $data['notes'], 'work_date' => $data['work_date']],
        );

        return redirect()->route('admin.attendance.index')->with('status', __('تم تسجيل الحضور يدوياً وحفظ سبب التعديل في سجل التدقيق.'));
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('attendance.delete'), 403);
        $deleted = 0;
        $skipped = 0;

        foreach ($this->bulkIds($request) as $id) {
            $record = AttendanceRecord::query()->find($id);
            if ($record === null) {
                $skipped++;
                continue;
            }
            $label = $record->employee?->full_name_ar.' — '.$record->work_date?->format('Y-m-d');
            $record->delete();
            AuditLogger::log('attendance.deleted', __('حذف سجل حضور: ').$label, null, ['record_id' => $record->id]);
            $deleted++;
        }

        return redirect()->route('admin.attendance.index')->with('status', $this->bulkSummary($deleted, $skipped));
    }

    public function bulkDestroyEvents(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('attendance.delete'), 403);
        $deleted = 0;
        $skipped = 0;

        foreach ($this->bulkIds($request) as $id) {
            $event = AttendanceEvent::query()->find($id);
            if ($event === null) {
                $skipped++;
                continue;
            }
            $event->delete();
            AuditLogger::log('attendance.event.deleted', __('حذف محاولة تسجيل مرفوضة'), null, ['event_id' => $id]);
            $deleted++;
        }

        return redirect()->route('admin.attendance.review')->with('status', $this->bulkSummary($deleted, $skipped));
    }

    public function destroy(Request $request, AttendanceRecord $record): RedirectResponse
    {
        abort_unless($request->user()->can('attendance.delete'), 403);

        $label = $record->employee?->full_name_ar.' — '.$record->work_date?->format('Y-m-d');
        $record->delete();

        AuditLogger::log('attendance.deleted', __('حذف سجل حضور: ').$label, null, ['record_id' => $record->id]);

        return redirect()->route('admin.attendance.index')->with('status', __('تم حذف سجل الحضور.'));
    }

    public function destroyEvent(Request $request, AttendanceEvent $event): RedirectResponse
    {
        abort_unless($request->user()->can('attendance.delete'), 403);

        $employee = $event->employee?->full_name_ar;
        $event->delete();

        AuditLogger::log('attendance.event.deleted', __('حذف محاولة تسجيل مرفوضة للموظف ').$employee, null, ['event_id' => $event->id]);

        return redirect()->route('admin.attendance.review')->with('status', __('تم حذف المحاولة المرفوضة.'));
    }
}
