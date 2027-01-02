<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\BulkDeletes;

use App\Enums\PermissionStatus;
use App\Models\AttendancePermission;
use App\Models\AttendancePermissionType;
use App\Models\Employee;
use App\Services\Attendance\AttendancePermissionService;
use App\Services\Notifications\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AttendancePermissionController extends Controller
{
    use BulkDeletes;

    public function __construct(
        private readonly AttendancePermissionService $permissions,
        private readonly NotificationService $notifications,
    ) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()->can('attendance-permissions.view'), 403);

        $filters = [
            'status' => $request->filled('status') ? $request->string('status')->toString() : null,
            'type' => $request->filled('type') ? $request->integer('type') : null,
            'employee' => $request->filled('employee') ? $request->integer('employee') : null,
            'from' => $request->filled('from') ? $request->date('from')->toDateString() : null,
            'to' => $request->filled('to') ? $request->date('to')->toDateString() : null,
        ];

        $query = AttendancePermission::query()
            ->with(['employee.department', 'employee.workLocation', 'type', 'decidedBy'])
            ->when($filters['status'], fn ($q, string $status) => $q->where('status', $status))
            ->when($filters['type'], fn ($q, int $type) => $q->where('attendance_permission_type_id', $type))
            ->when($filters['employee'], fn ($q, int $employee) => $q->where('employee_id', $employee))
            ->when($filters['from'], fn ($q, string $from) => $q->whereDate('work_date', '>=', $from))
            ->when($filters['to'], fn ($q, string $to) => $q->whereDate('work_date', '<=', $to))
            ->orderByDesc('work_date')
            ->orderByDesc('id');

        $permissions = $query->paginate(25)->withQueryString();

        $stats = [
            'pending' => AttendancePermission::query()->pending()->count(),
            'approved' => AttendancePermission::query()->approved()->count(),
            'today' => AttendancePermission::query()->whereDate('work_date', now()->toDateString())->count(),
            'minutes' => (int) AttendancePermission::query()->approved()->whereMonth('work_date', now()->month)->whereYear('work_date', now()->year)->sum('minutes'),
        ];

        return view('admin.permissions.index', [
            'permissions' => $permissions,
            'filters' => $filters,
            'stats' => $stats,
            'types' => AttendancePermissionType::query()->orderBy('sort_order')->get(),
            'employees' => Employee::query()->orderBy('full_name_ar')->get(['id', 'full_name_ar', 'employee_number']),
            'statuses' => PermissionStatus::cases(),
        ]);
    }

    public function create(Request $request): View
    {
        abort_unless($request->user()->can('attendance-permissions.create'), 403);

        return view('admin.permissions.create', [
            'types' => AttendancePermissionType::query()->active()->orderBy('sort_order')->get(),
            'employees' => Employee::query()->active()->orderBy('full_name_ar')->get(),
            'selectedEmployee' => $request->integer('employee') ?: null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('attendance-permissions.create'), 403);

        $data = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'attendance_permission_type_id' => ['required', 'exists:attendance_permission_types,id'],
            'work_date' => ['required', 'date'],
            'from_time' => ['required', 'date_format:H:i'],
            'to_time' => ['required', 'date_format:H:i'],
            'reason' => ['nullable', 'string', 'max:1000'],
            'attachment' => ['nullable', 'file', 'max:4096'],
        ]);

        if ($request->hasFile('attachment')) {
            $data['attachment_path'] = $request->file('attachment')->store('permission-attachments', 'local');
        }

        $employee = Employee::query()->findOrFail($data['employee_id']);

        $permission = $this->permissions->create($employee, $data, $request->user());

        return redirect()->route('admin.permissions.show', $permission)
            ->with('status', __('تم إنشاء الإذن.'));
    }

    public function show(AttendancePermission $permission): View
    {
        abort_unless(request()->user()->can('attendance-permissions.view'), 403);

        $permission->load(['employee.department', 'employee.workLocation', 'type', 'decidedBy', 'createdBy', 'record']);

        return view('admin.permissions.show', [
            'permission' => $permission,
            'sameDay' => AttendancePermission::query()
                ->with('type')
                ->where('employee_id', $permission->employee_id)
                ->whereDate('work_date', $permission->work_date)
                ->whereKeyNot($permission->id)
                ->get(),
        ]);
    }

    public function approve(Request $request, AttendancePermission $permission): RedirectResponse
    {
        abort_unless($request->user()->can('attendance-permissions.approve'), 403);

        $data = $request->validate(['decision_note' => ['nullable', 'string', 'max:1000']]);

        $this->permissions->approve($permission, $request->user(), $data['decision_note'] ?? null);

        $this->notifications->send(
            $permission->employee,
            __('اعتماد إذن'),
            __('تم اعتماد :type بتاريخ :date (:window).', [
                'type' => $permission->type->name_ar,
                'date' => $permission->work_date->toDateString(),
                'window' => $permission->windowLabel(),
            ]),
            'attendance',
            ['action' => 'permission_approved', 'permission_id' => (string) $permission->id],
        );

        return redirect()->route('admin.permissions.show', $permission)->with('status', __('تم اعتماد الإذن.'));
    }

    public function rejectForm(Request $request, AttendancePermission $permission): View
    {
        abort_unless($request->user()->can('attendance-permissions.approve'), 403);

        return view('admin.permissions.reject', ['permission' => $permission->load(['employee', 'type'])]);
    }

    public function reject(Request $request, AttendancePermission $permission): RedirectResponse
    {
        abort_unless($request->user()->can('attendance-permissions.approve'), 403);

        $data = $request->validate(['decision_note' => ['required', 'string', 'max:1000']]);

        $this->permissions->reject($permission, $request->user(), $data['decision_note']);

        $this->notifications->send(
            $permission->employee,
            __('رفض إذن'),
            __('تم رفض :type بتاريخ :date. السبب: :reason', [
                'type' => $permission->type->name_ar,
                'date' => $permission->work_date->toDateString(),
                'reason' => $data['decision_note'],
            ]),
            'attendance',
            ['action' => 'permission_rejected', 'permission_id' => (string) $permission->id],
        );

        return redirect()->route('admin.permissions.show', $permission)->with('status', __('تم رفض الإذن.'));
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('attendance-permissions.delete'), 403);
        $deleted = 0;
        $skipped = 0;

        foreach ($this->bulkIds($request) as $id) {
            $permission = AttendancePermission::query()->find($id);
            if ($permission === null) {
                $skipped++;
                continue;
            }
            if ($permission->attachment_path !== null) {
                Storage::disk('local')->delete($permission->attachment_path);
            }
            $permission->delete();
            $deleted++;
        }

        return redirect()->route('admin.permissions.index')->with('status', $this->bulkSummary($deleted, $skipped));
    }

    public function destroy(Request $request, AttendancePermission $permission): RedirectResponse
    {
        abort_unless($request->user()->can('attendance-permissions.delete'), 403);

        if ($permission->attachment_path !== null) {
            Storage::disk('local')->delete($permission->attachment_path);
        }

        $permission->delete();

        return redirect()->route('admin.permissions.index')->with('status', __('تم حذف الإذن.'));
    }
}
