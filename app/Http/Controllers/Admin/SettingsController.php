<?php

namespace App\Http\Controllers\Admin;

use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\LeaveType;
use App\Models\OfficialHoliday;
use App\Models\WorkLocation;
use App\Support\SettingsCatalog;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(): View
    {
        return view('admin.settings.index', [
            'groups' => SettingsCatalog::groups(),
            'counts' => [
                'employees' => Employee::query()->count(),
                'locations' => WorkLocation::query()->count(),
                'leave_types' => LeaveType::query()->count(),
                'holidays' => OfficialHoliday::query()->count(),
                'attendance' => AttendanceRecord::query()->count(),
            ],
        ]);
    }
}
