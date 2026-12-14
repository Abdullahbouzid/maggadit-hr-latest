<?php

namespace App\Http\Controllers\Admin;

use App\Models\AttendanceRecord;
use App\Models\Department;
use App\Models\Employee;
use App\Models\WorkLocation;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        [$from, $to] = $this->range($request);

        $records = AttendanceRecord::query()
            ->with(['employee.department', 'workLocation'])
            ->whereBetween('work_date', [$from, $to])
            ->when($request->filled('location'), fn ($q) => $q->where('work_location_id', $request->integer('location')))
            ->when($request->filled('department'), fn ($q) => $q->whereHas('employee', fn ($q) => $q->where('department_id', $request->integer('department'))))
            ->get();

        $byEmployee = $records->groupBy('employee_id')->map(function ($rows) {
            return [
                'employee' => $rows->first()->employee,
                'days' => $rows->count(),
                'worked' => round($rows->sum('worked_minutes') / 60, 1),
                'late' => (int) $rows->sum('late_minutes'),
                'overtime' => (int) $rows->sum('overtime_minutes'),
                'absent' => $rows->where('status.value', 'absent')->count(),
            ];
        })->sortByDesc('worked');

        return view('admin.reports.index', [
            'from' => $from->toDateString(),
            'to' => $to->toDateString(),
            'byEmployee' => $byEmployee,
            'locations' => WorkLocation::query()->orderBy('name_ar')->get(),
            'departments' => Department::query()->orderBy('name_ar')->get(),
            'summary' => [
                'records' => $records->count(),
                'employees' => $byEmployee->count(),
                'worked' => round($records->sum('worked_minutes') / 60, 1),
                'late' => (int) $records->sum('late_minutes'),
                'overtime' => (int) $records->sum('overtime_minutes'),
            ],
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        abort_unless($request->user()->can('reports.export'), 403);

        [$from, $to] = $this->range($request);

        $records = AttendanceRecord::query()
            ->with(['employee', 'workLocation'])
            ->whereBetween('work_date', [$from, $to])
            ->orderBy('work_date')
            ->get();

        $filename = 'attendance-'.$from->toDateString().'-'.$to->toDateString().'.csv';

        return response()->streamDownload(function () use ($records): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [__('الرقم الوظيفي'), __('الموظف'), __('الموقع'), __('التاريخ'), __('الحضور'), __('الانصراف'), __('ساعات العمل'), __('تأخير (د)'), __('إضافي (د)'), __('الحالة')]);

            foreach ($records as $r) {
                fputcsv($out, [
                    $r->employee?->employee_number,
                    $r->employee?->full_name_ar,
                    $r->workLocation?->name_ar,
                    $r->work_date->toDateString(),
                    $r->check_in_at?->format('H:i'),
                    $r->check_out_at?->format('H:i'),
                    number_format($r->worked_minutes / 60, 2),
                    $r->late_minutes,
                    $r->overtime_minutes,
                    $r->status->getLabel(),
                ]);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return array{0: Carbon, 1: Carbon} */
    private function range(Request $request): array
    {
        $from = $request->filled('from') ? Carbon::parse($request->date('from')) : Carbon::now()->startOfMonth();
        $to = $request->filled('to') ? Carbon::parse($request->date('to')) : Carbon::now();

        return [$from->startOfDay(), $to->endOfDay()];
    }
}
