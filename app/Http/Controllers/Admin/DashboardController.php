<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AttendanceStatus;
use App\Models\AttendanceEvent;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\OfficialHoliday;
use App\Models\WorkLocation;
use App\Services\Schedule\WorkScheduleResolver;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $today = Carbon::today();

        $presentToday = AttendanceRecord::query()
            ->whereDate('work_date', $today)
            ->whereIn('status', [AttendanceStatus::Present, AttendanceStatus::Late, AttendanceStatus::Overtime])
            ->count();

        $lateToday = AttendanceRecord::query()->whereDate('work_date', $today)->where('late_minutes', '>', 0)->count();

        $onLeaveToday = LeaveRequest::query()
            ->where('status', 'approved')
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->count();

        $totalEmployees = Employee::query()->active()->count();

        $resolver = app(WorkScheduleResolver::class);
        $workingBySchedule = [];
        $scheduledToday = Employee::query()
            ->active()
            ->with(['workSchedule', 'scheduleAssignments.schedule.days'])
            ->get()
            ->filter(function (Employee $employee) use ($resolver, $today, &$workingBySchedule): bool {
                $rule = $resolver->for($employee, $today);
                $key = $rule->schedule?->id ?? 0;

                return $workingBySchedule[$key] ??= $rule->isWorkingDay;
            })
            ->count();

        $onHoliday = OfficialHoliday::query()
            ->active()
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->exists();

        $isRestDay = $scheduledToday === 0 || $onHoliday;

        $absentToday = $isRestDay ? 0 : max(0, $scheduledToday - $presentToday - $onLeaveToday);

        $stats = [
            'present' => $presentToday,
            'late' => $lateToday,
            'absent' => $absentToday,
            'on_leave' => $onLeaveToday,
            'scheduled' => $scheduledToday,
            'is_rest_day' => $isRestDay,
            'total' => $totalEmployees,
            'worked_hours' => round(AttendanceRecord::query()->whereDate('work_date', $today)->sum('worked_minutes') / 60, 1),
            'overtime_hours' => round(AttendanceRecord::query()->whereDate('work_date', $today)->sum('overtime_minutes') / 60, 1),
        ];

        $records = AttendanceRecord::query()
            ->with(['employee', 'workLocation'])
            ->whereDate('work_date', $today)
            ->latest('check_in_at')
            ->limit(8)
            ->get();

        $pendingRequests = LeaveRequest::query()
            ->with(['employee', 'leaveType'])
            ->pending()
            ->latest('submitted_at')
            ->limit(5)
            ->get();

        $upcomingHolidays = OfficialHoliday::query()
            ->active()
            ->whereDate('end_date', '>=', $today)
            ->orderBy('start_date')
            ->limit(3)
            ->get();

        $rejectedToday = AttendanceEvent::query()
            ->whereDate('created_at', $today)
            ->where('result', 'rejected')
            ->count();

        $locations = WorkLocation::query()->withCount('employees')->orderBy('name_ar')->get();

        $yesterday = $today->copy()->subDay();

        $presentYesterday = AttendanceRecord::query()
            ->whereDate('work_date', $yesterday)
            ->whereIn('status', [AttendanceStatus::Present, AttendanceStatus::Late, AttendanceStatus::Overtime])
            ->count();

        $lateYesterday = AttendanceRecord::query()->whereDate('work_date', $yesterday)->where('late_minutes', '>', 0)->count();

        $workedYesterday = round(AttendanceRecord::query()->whereDate('work_date', $yesterday)->sum('worked_minutes') / 60, 1);

        $deltas = [
            'present' => $presentToday - $presentYesterday,
            'late' => $lateToday - $lateYesterday,
            'worked' => round($stats['worked_hours'] - $workedYesterday, 1),
        ];

        $attendanceRate = $scheduledToday > 0 ? (int) round($presentToday / $scheduledToday * 100) : 0;

        $presentOnly = max(0, $presentToday - $lateToday);

        $distribution = [
            ['label' => __('حاضر'), 'value' => $presentOnly, 'color' => '#17A06D'],
            ['label' => __('متأخر'), 'value' => $lateToday, 'color' => '#D98A0B'],
            ['label' => __('غائب'), 'value' => $absentToday, 'color' => '#D64550'],
            ['label' => __('إجازة معتمدة'), 'value' => $onLeaveToday, 'color' => '#3B87C7'],
        ];

        $circumference = 339.3;
        $donut = [];
        $offset = 0.0;
        foreach ($distribution as $slice) {
            $length = $totalEmployees > 0 ? ($slice['value'] / max($totalEmployees, 1)) * $circumference : 0;
            $donut[] = $slice + ['length' => round($length, 1), 'offset' => round(-$offset, 1)];
            $offset += $length;
        }

        $weekly = [];
        foreach (range(6, 0) as $daysAgo) {
            $date = $today->copy()->subDays($daysAgo);
            $weekly[] = [
                'label' => $date->translatedFormat('D'),
                'present' => AttendanceRecord::query()
                    ->whereDate('work_date', $date)
                    ->whereIn('status', [AttendanceStatus::Present, AttendanceStatus::Late, AttendanceStatus::Overtime])
                    ->count(),
                'late' => AttendanceRecord::query()->whereDate('work_date', $date)->where('late_minutes', '>', 0)->count(),
            ];
        }
        $weeklyMax = max(1, collect($weekly)->max('present'));

        $pinPositions = [[28, 34], [60, 22], [72, 58], [44, 74], [18, 62]];
        $pinTones = ['', 'green', 'amber', 'blue', 'green'];
        $mapPins = $locations->values()->map(function (WorkLocation $location, int $index) use ($pinPositions, $pinTones) {
            [$left, $top] = $pinPositions[$index % count($pinPositions)];

            return [
                'name' => $location->name_ar,
                'radius' => $location->geofence_radius_m,
                'left' => $left,
                'top' => $top,
                'tone' => $pinTones[$index % count($pinTones)],
            ];
        });

        return view('admin.dashboard', compact(
            'stats', 'records', 'pendingRequests', 'upcomingHolidays', 'rejectedToday', 'locations',
            'deltas', 'attendanceRate', 'donut', 'weekly', 'weeklyMax', 'mapPins',
        ));

    }
}
