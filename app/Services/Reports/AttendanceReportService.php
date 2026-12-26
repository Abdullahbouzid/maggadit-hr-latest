<?php

namespace App\Services\Reports;

use App\Models\AttendanceRecord;
use App\Models\Department;
use App\Models\Employee;
use App\Models\WorkLocation;
use App\Models\WorkSchedule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class AttendanceReportService
{
    /**
     * @return array<string, mixed>
     */
    public function filters(Request $request): array
    {
        $from = $request->filled('from') ? Carbon::parse($request->date('from')) : Carbon::now()->startOfMonth();
        $to = $request->filled('to') ? Carbon::parse($request->date('to')) : Carbon::now();

        if ($to->lessThan($from)) {
            [$from, $to] = [$to, $from];
        }

        return [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'employee' => $request->filled('employee') ? $request->integer('employee') : null,
            'q' => $request->filled('q') ? $request->string('q')->toString() : null,
            'department' => $request->filled('department') ? $request->integer('department') : null,
            'location' => $request->filled('location') ? $request->integer('location') : null,
            'status' => $request->filled('status') ? $request->string('status')->toString() : null,
            'schedule' => $request->filled('schedule') ? $request->integer('schedule') : null,
            'registration' => in_array($request->string('registration')->toString(), ['manual', 'auto'], true)
                ? $request->string('registration')->toString()
                : null,
            'late_only' => $request->boolean('late_only'),
            'overtime_only' => $request->boolean('overtime_only'),
            'missing_checkout' => $request->boolean('missing_checkout'),
            'with_permissions' => $request->boolean('with_permissions'),
        ];
    }

    public function query(array $filters): Builder
    {
        return AttendanceRecord::query()
            ->with(['employee.department', 'employee.jobPosition', 'employee.workSchedule', 'workLocation', 'permissions.type', 'adjustments'])
            ->whereBetween('work_date', [$filters['from'], $filters['to']])
            ->when($filters['employee'], fn (Builder $q, int $id) => $q->where('employee_id', $id))
            ->when($filters['q'], fn (Builder $q, string $term) => $q->whereHas('employee', fn (Builder $e) => $e->search($term)))
            ->when($filters['department'], fn (Builder $q, int $id) => $q->whereHas('employee', fn (Builder $e) => $e->where('department_id', $id)))
            ->when($filters['location'], fn (Builder $q, int $id) => $q->where('work_location_id', $id))
            ->when($filters['status'], fn (Builder $q, string $status) => $q->where('status', $status))
            ->when($filters['schedule'], fn (Builder $q, int $id) => $q->whereHas('employee', fn (Builder $e) => $e->where('work_schedule_id', $id)))
            ->when($filters['registration'] === 'manual', fn (Builder $q) => $q->where('is_manual', true))
            ->when($filters['registration'] === 'auto', fn (Builder $q) => $q->where('is_manual', false))
            ->when($filters['late_only'], fn (Builder $q) => $q->where('late_minutes', '>', 0))
            ->when($filters['overtime_only'], fn (Builder $q) => $q->where('overtime_minutes', '>', 0))
            ->when($filters['missing_checkout'], fn (Builder $q) => $q->whereNotNull('check_in_at')->whereNull('check_out_at'))
            ->when($filters['with_permissions'], fn (Builder $q) => $q->where('permission_minutes', '>', 0))
            ->orderBy('work_date')
            ->orderBy('employee_id');
    }

    /**
     * @return Collection<int, AttendanceRecord>
     */
    public function records(array $filters): Collection
    {
        return $this->query($filters)->get();
    }

    /**
     * @param  Collection<int, AttendanceRecord>  $records
     * @return array<string, mixed>
     */
    public function summary(Collection $records): array
    {
        $present = $records->filter(fn (AttendanceRecord $r): bool => $r->check_in_at !== null)->count();

        return [
            'records' => $records->count(),
            'employees' => $records->pluck('employee_id')->unique()->count(),
            'present' => $present,
            'absent' => $records->filter(fn (AttendanceRecord $r): bool => $r->status->value === 'absent')->count(),
            'late' => $records->filter(fn (AttendanceRecord $r): bool => $r->late_minutes > 0)->count(),
            'late_minutes' => (int) $records->sum('late_minutes'),
            'overtime_minutes' => (int) $records->sum('overtime_minutes'),
            'missing_checkout' => $records->filter(fn (AttendanceRecord $r): bool => $r->check_in_at !== null && $r->check_out_at === null)->count(),
            'worked_hours' => round($records->sum('worked_minutes') / 60, 1),
            'permission_minutes' => (int) $records->sum('permission_minutes'),
            'permissions' => $records->filter(fn (AttendanceRecord $r): bool => (int) $r->permission_minutes > 0)->count(),
        ];
    }

    /**
     * @param  Collection<int, AttendanceRecord>  $records
     * @return Collection<int, array<string, mixed>>
     */
    public function byEmployee(Collection $records): Collection
    {
        return $records->groupBy('employee_id')->map(function (Collection $rows): array {
            /** @var AttendanceRecord $first */
            $first = $rows->first();

            return [
                'employee' => $first->employee,
                'days' => $rows->count(),
                'worked' => round($rows->sum('worked_minutes') / 60, 1),
                'late' => (int) $rows->sum('late_minutes'),
                'overtime' => (int) $rows->sum('overtime_minutes'),
                'absent' => $rows->filter(fn (AttendanceRecord $r): bool => $r->status->value === 'absent')->count(),
                'permission_minutes' => (int) $rows->sum('permission_minutes'),
            ];
        })->sortByDesc('worked')->values();
    }

    /**
     * @return array<string, Collection<int, mixed>>
     */
    public function filterOptions(): array
    {
        return [
            'locations' => WorkLocation::query()->orderBy('name_ar')->get(),
            'departments' => Department::query()->orderBy('name_ar')->get(),
            'schedules' => WorkSchedule::query()->orderBy('name')->get(),
            'employees' => Employee::query()->orderBy('full_name_ar')->get(['id', 'full_name_ar', 'employee_number']),
        ];
    }
}
