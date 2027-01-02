<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\BulkDeletes;

use App\Models\Employee;
use App\Models\EmployeeScheduleAssignment;
use App\Models\WorkSchedule;
use App\Models\WorkShift;
use App\Services\Audit\AuditLogger;
use App\Services\Schedule\WorkScheduleResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class WorkScheduleController extends Controller
{
    use BulkDeletes;

    public function index(Request $request): View
    {
        abort_unless($request->user()->can('work-schedules.view'), 403);

        $schedules = WorkSchedule::query()
            ->with('days')
            ->withCount(['employees', 'shifts'])
            ->orderBy('name')
            ->get();

        return view('admin.schedules.index', [
            'schedules' => $schedules,
            'shifts' => WorkShift::query()
                ->with('schedule')
                ->withCount('assignments')
                ->orderBy('name')
                ->get(),
            'unassignedEmployees' => Employee::query()->whereNull('work_schedule_id')->count(),
            'totalEmployees' => Employee::query()->count(),
        ]);
    }

    public function create(): View
    {
        return view('admin.schedules.create', $this->formData());
    }

    public function edit(WorkSchedule $schedule): View
    {
        return view('admin.schedules.edit', $this->formData($schedule) + ['schedule' => $schedule]);
    }

    public function show(WorkSchedule $schedule): View
    {
        $schedule->load(['days', 'shifts']);

        return view('admin.schedules.show', [
            'schedule' => $schedule,
            'employees' => $schedule->employees()->with(['department', 'workLocation'])->orderBy('full_name_ar')->get(),
            'assignments' => $schedule->assignments()->with(['employee', 'assignedBy'])->latest('effective_from')->limit(20)->get(),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(?WorkSchedule $schedule = null): array
    {
        $weekDays = $schedule ? app(WorkScheduleResolver::class)->weekDays($schedule) : [];

        return [
            'schedule' => $schedule,
            'dayNames' => [__('الأحد'), __('الإثنين'), __('الثلاثاء'), __('الأربعاء'), __('الخميس'), __('الجمعة'), __('السبت')],
            'rows' => collect(range(0, 6))->map(function (int $weekday) use ($weekDays, $schedule): array {
                $existing = $weekDays[$weekday] ?? null;

                return [
                    'weekday' => $weekday,
                    'is_working_day' => $existing?->is_working_day ?? in_array($weekday, config('hr.attendance.default_work_days', [0, 1, 2, 3, 4]), true),
                    'start_time' => $existing?->start_time ? substr((string) $existing->start_time, 0, 5) : ($schedule?->start_time ? substr((string) $schedule->start_time, 0, 5) : '08:00'),
                    'end_time' => $existing?->end_time ? substr((string) $existing->end_time, 0, 5) : ($schedule?->end_time ? substr((string) $schedule->end_time, 0, 5) : '16:00'),
                    'grace_minutes' => $existing?->grace_minutes ?? ($schedule?->grace_minutes ?? 15),
                    'break_minutes' => $existing?->break_minutes ?? ($schedule?->break_minutes ?? 60),
                    'punch_in_from' => $existing?->punch_in_from ? substr((string) $existing->punch_in_from, 0, 5) : ($schedule?->punch_in_from ? substr((string) $schedule->punch_in_from, 0, 5) : ''),
                    'punch_in_to' => $existing?->punch_in_to ? substr((string) $existing->punch_in_to, 0, 5) : ($schedule?->punch_in_to ? substr((string) $schedule->punch_in_to, 0, 5) : ''),
                    'punch_out_from' => $existing?->punch_out_from ? substr((string) $existing->punch_out_from, 0, 5) : ($schedule?->punch_out_from ? substr((string) $schedule->punch_out_from, 0, 5) : ''),
                    'punch_out_to' => $existing?->punch_out_to ? substr((string) $existing->punch_out_to, 0, 5) : ($schedule?->punch_out_to ? substr((string) $schedule->punch_out_to, 0, 5) : ''),
                ];
            })->all(),
            'schedules' => WorkSchedule::query()->orderBy('name')->get(['id', 'name']),
        ];
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('work-schedules.create'), 403);

        $data = $this->validated($request);

        $schedule = DB::transaction(function () use ($data): WorkSchedule {
            $schedule = WorkSchedule::query()->create($data['schedule']);
            $this->syncDays($schedule, $data['days']);

            if ($schedule->is_default) {
                WorkSchedule::query()->whereKeyNot($schedule->id)->update(['is_default' => false]);
            }

            AuditLogger::log('work-schedule.created', __('إضافة جدول دوام: ').$schedule->name, $schedule);

            return $schedule;
        });

        return redirect()->route('admin.schedules.show', $schedule)->with('status', __('تم إنشاء جدول الدوام «').$schedule->name.'».');
    }

    public function update(Request $request, WorkSchedule $schedule): RedirectResponse
    {
        abort_unless($request->user()->can('work-schedules.update'), 403);

        $data = $this->validated($request, $schedule);

        DB::transaction(function () use ($schedule, $data): void {
            $schedule->update($data['schedule']);
            $this->syncDays($schedule, $data['days']);

            if ($schedule->is_default) {
                WorkSchedule::query()->whereKeyNot($schedule->id)->update(['is_default' => false]);
            }

            AuditLogger::log('work-schedule.updated', __('تعديل جدول دوام: ').$schedule->name, $schedule);
        });

        return redirect()->route('admin.schedules.show', $schedule)->with('status', __('تم تحديث جدول الدوام.'));
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('work-schedules.delete'), 403);
        $deleted = 0;
        $skipped = 0;

        foreach ($this->bulkIds($request) as $id) {
            $schedule = WorkSchedule::query()->find($id);
            if ($schedule === null || $schedule->employees()->exists() || $schedule->assignments()->exists()) {
                $skipped++;
                continue;
            }
            $schedule->delete();
            AuditLogger::log('work-schedule.deleted', __('حذف جدول دوام: ').$schedule->name);
            $deleted++;
        }

        return redirect()->route('admin.schedules.index')->with('status', $this->bulkSummary($deleted, $skipped));
    }

    public function destroy(Request $request, WorkSchedule $schedule): RedirectResponse
    {
        abort_unless($request->user()->can('work-schedules.delete'), 403);

        if ($schedule->employees()->exists() || $schedule->assignments()->exists()) {
            return back()->withErrors(['schedule' => __('لا يمكن حذف جدول دوام مرتبط بموظفين. أعد إسناد الموظفين أولاً.')]);
        }

        $schedule->delete();

        AuditLogger::log('work-schedule.deleted', __('حذف جدول دوام: ').$schedule->name);

        return redirect()->route('admin.schedules.index')->with('status', __('تم حذف جدول الدوام.'));
    }

    public function assign(Request $request): View
    {
        abort_unless($request->user()->can('work-schedules.view'), 403);

        return view('admin.schedules.assign', [
            'schedules' => WorkSchedule::query()->with('days')->withCount('employees')->orderBy('name')->get(),
            'employees' => Employee::query()
                ->with(['workSchedule', 'department'])
                ->orderBy('employee_number')
                ->get(),
            'history' => EmployeeScheduleAssignment::query()
                ->with(['employee', 'schedule', 'assignedBy'])
                ->latest('effective_from')
                ->limit(40)
                ->get(),
        ]);
    }

    public function assignStore(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('work-schedules.assign'), 403);

        $data = $request->validate([
            'work_schedule_id' => ['required', 'exists:work_schedules,id'],
            'employee_ids' => ['required', 'array', 'min:1'],
            'employee_ids.*' => ['integer', 'exists:employees,id'],
            'effective_from' => ['required', 'date'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $schedule = WorkSchedule::query()->findOrFail($data['work_schedule_id']);
        $from = Carbon::parse($data['effective_from'])->startOfDay();

        DB::transaction(function () use ($data, $schedule, $from, $request): void {
            foreach ($data['employee_ids'] as $employeeId) {
                EmployeeScheduleAssignment::query()
                    ->where('employee_id', $employeeId)
                    ->where(function ($query) use ($from): void {
                        $query->whereNull('effective_to')
                            ->orWhereDate('effective_to', '>=', $from->toDateString());
                    })
                    ->update(['effective_to' => $from->copy()->subDay()->toDateString()]);

                EmployeeScheduleAssignment::query()->create([
                    'employee_id' => $employeeId,
                    'work_schedule_id' => $schedule->id,
                    'effective_from' => $from->toDateString(),
                    'reason' => $data['reason'] ?? null,
                    'assigned_by' => $request->user()->id,
                ]);

                Employee::query()->whereKey($employeeId)->update(['work_schedule_id' => $schedule->id]);
            }

            AuditLogger::log(
                'work-schedule.assigned',
                __('إسناد ').count($data['employee_ids']).__(' موظف إلى جدول: ').$schedule->name,
                $schedule,
            );
        });

        return redirect()->route('admin.schedules.assign')->with('status', __('تم إسناد ').count($data['employee_ids']).__(' موظف إلى «').$schedule->name.__('» اعتباراً من ').$from->format('Y-m-d').'.');
    }

    /**
     * @return array{schedule: array<string, mixed>, days: array<int, array<string, mixed>>}
     */
    private function validated(Request $request, ?WorkSchedule $schedule = null): array
    {
        $data = $request->validate([
            'code' => ['nullable', 'string', 'max:30', 'unique:work_schedules,code,'.($schedule?->id ?? 'NULL')],
            'name' => ['required', 'string', 'max:100'],
            'name_en' => ['nullable', 'string', 'max:100'],
            'type' => ['required', 'in:fixed,shift,flexible'],
            'daily_hours' => ['required', 'numeric', 'between:1,24'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i'],
            'grace_minutes' => ['required', 'integer', 'between:0,180'],
            'break_minutes' => ['required', 'integer', 'between:0,300'],
            'punch_in_from' => ['nullable', 'date_format:H:i'],
            'punch_in_to' => ['nullable', 'date_format:H:i'],
            'punch_out_from' => ['nullable', 'date_format:H:i'],
            'punch_out_to' => ['nullable', 'date_format:H:i'],
            'early_leave_grace_minutes' => ['nullable', 'integer', 'between:0,180'],
            'overtime_minimum_minutes' => ['nullable', 'integer', 'between:0,240'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'days' => ['array'],
            'days.*.is_working_day' => ['nullable', 'boolean'],
            'days.*.start_time' => ['nullable', 'date_format:H:i'],
            'days.*.end_time' => ['nullable', 'date_format:H:i'],
            'days.*.grace_minutes' => ['nullable', 'integer', 'between:0,180'],
            'days.*.break_minutes' => ['nullable', 'integer', 'between:0,300'],
            'days.*.punch_in_from' => ['nullable', 'date_format:H:i'],
            'days.*.punch_in_to' => ['nullable', 'date_format:H:i'],
            'days.*.punch_out_from' => ['nullable', 'date_format:H:i'],
            'days.*.punch_out_to' => ['nullable', 'date_format:H:i'],
        ]);

        $daysInput = $data['days'] ?? [];
        unset($data['days']);

        $data['is_default'] = $request->boolean('is_default');
        $data['is_active'] = $request->boolean('is_active', true);
        $data['early_leave_grace_minutes'] = (int) ($data['early_leave_grace_minutes'] ?? 0);
        $data['overtime_minimum_minutes'] = (int) ($data['overtime_minimum_minutes'] ?? config('hr.attendance.overtime_minimum_minutes', 30));
        $data['crosses_midnight'] = $data['end_time'] <= $data['start_time'];

        $days = [];
        $workingWeekdays = [];

        foreach (range(0, 6) as $weekday) {
            $day = $daysInput[$weekday] ?? [];
            $enabled = filter_var($day['is_working_day'] ?? false, FILTER_VALIDATE_BOOLEAN);

            if ($enabled) {
                $workingWeekdays[] = $weekday;
            }

            $days[$weekday] = [
                'weekday' => $weekday,
                'is_working_day' => $enabled,
                'start_time' => $enabled ? ($day['start_time'] ?? $data['start_time']) : null,
                'end_time' => $enabled ? ($day['end_time'] ?? $data['end_time']) : null,
                'grace_minutes' => $enabled ? (int) ($day['grace_minutes'] ?? $data['grace_minutes']) : null,
                'break_minutes' => $enabled ? (int) ($day['break_minutes'] ?? $data['break_minutes']) : null,
                'crosses_midnight' => $enabled && ($day['end_time'] ?? $data['end_time']) <= ($day['start_time'] ?? $data['start_time']),
                'punch_in_from' => $enabled ? ($day['punch_in_from'] ?? null) : null,
                'punch_in_to' => $enabled ? ($day['punch_in_to'] ?? null) : null,
                'punch_out_from' => $enabled ? ($day['punch_out_from'] ?? null) : null,
                'punch_out_to' => $enabled ? ($day['punch_out_to'] ?? null) : null,
            ];
        }

        $data['work_days'] = $workingWeekdays;

        return ['schedule' => $data, 'days' => $days];
    }

    /**
     * @param  array<int, array<string, mixed>>  $days
     */
    private function syncDays(WorkSchedule $schedule, array $days): void
    {
        foreach ($days as $day) {
            $schedule->days()->updateOrCreate(['weekday' => $day['weekday']], $day);
        }
    }
}
