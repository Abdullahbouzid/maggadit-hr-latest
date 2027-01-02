<?php

use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\AttendanceController;
use App\Http\Controllers\Admin\AttendancePermissionController;
use App\Http\Controllers\Admin\AttendancePermissionTypeController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DepartmentController;
use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\EmployeeImportController;
use App\Http\Controllers\Admin\EmployeeLocationController;
use App\Http\Controllers\Admin\HolidayController;
use App\Http\Controllers\Admin\JobPositionController;
use App\Http\Controllers\Admin\LeaveBalanceController;
use App\Http\Controllers\Admin\LeaveRequestController;
use App\Http\Controllers\Admin\LeaveTypeController;
use App\Http\Controllers\Admin\MissedCheckoutController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\TransferController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\WorkLocationController;
use App\Http\Controllers\Admin\WorkScheduleController;
use App\Http\Controllers\Admin\WorkShiftController;
use App\Http\Middleware\SetLocale;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('admin.dashboard'));

Route::get('/locale/{locale}', function (string $locale) {
    abort_unless(in_array($locale, SetLocale::SUPPORTED, true), 404);
    session(['locale' => $locale]);

    return redirect()->back()->withCookie(cookie()->forever('locale', $locale));
})->name('locale.switch');

Route::get('/login', [AuthController::class, 'showLogin'])->name('admin.login');
Route::post('/login', [AuthController::class, 'login'])->name('admin.login.attempt');

Route::view('/privacy', 'legal.privacy')->name('legal.privacy');
Route::view('/support', 'legal.support')->name('legal.support');

Route::get('/download/app', function () {
    $apk = public_path('downloads/maggadit-attendance-latest.apk');
    abort_unless(is_file($apk), 404);

    return response()->download($apk, 'maggadit-attendance.apk', ['Content-Type' => 'application/vnd.android.package-archive']);
})->name('app.download');

Route::get('/download/source', function () {
    $zip = public_path('downloads/maggadit-attendance-source-latest.zip');
    abort_unless(is_file($zip), 404);

    return response()->download($zip, 'maggadit-attendance-source.zip', ['Content-Type' => 'application/zip']);
})->name('source.download');

Route::get('/download/full', function () {
    $zip = public_path('downloads/maggadit-attendance-full-latest.zip');
    abort_unless(is_file($zip), 404);

    return response()->download($zip, 'maggadit-attendance-full.zip', ['Content-Type' => 'application/zip']);
})->name('full.download');

Route::prefix('admin')->name('admin.')->middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/', DashboardController::class)->name('dashboard');

    Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
    Route::get('/employees/create', [EmployeeController::class, 'create'])->name('employees.create');
    Route::post('/employees', [EmployeeController::class, 'store'])->name('employees.store');
    Route::post('/employees/bulk', [EmployeeController::class, 'bulkUpdate'])->name('employees.bulk');
    Route::get('/employees/import', [EmployeeImportController::class, 'index'])->name('employees.import');
    Route::get('/employees/import/template', [EmployeeImportController::class, 'template'])->name('employees.import.template');
    Route::post('/employees/import', [EmployeeImportController::class, 'store'])->name('employees.import.store');
    Route::get('/employees/{employee}', [EmployeeController::class, 'show'])->name('employees.show');
    Route::get('/employees/{employee}/edit', [EmployeeController::class, 'edit'])->name('employees.edit');
    Route::put('/employees/{employee}', [EmployeeController::class, 'update'])->name('employees.update');
    Route::delete('/employees/bulk', [EmployeeController::class, 'bulkDestroy'])->name('employees.bulk-destroy');
    Route::delete('/employees/{employee}', [EmployeeController::class, 'destroy'])->name('employees.destroy');

    Route::get('/schedules', [WorkScheduleController::class, 'index'])->name('schedules.index');
    Route::get('/schedules/create', [WorkScheduleController::class, 'create'])->name('schedules.create');
    Route::post('/schedules', [WorkScheduleController::class, 'store'])->name('schedules.store');
    Route::get('/schedules/assign', [WorkScheduleController::class, 'assign'])->name('schedules.assign');
    Route::post('/schedules/assign', [WorkScheduleController::class, 'assignStore'])->name('schedules.assign.store');
    Route::get('/schedules/{schedule}', [WorkScheduleController::class, 'show'])->name('schedules.show');
    Route::get('/schedules/{schedule}/edit', [WorkScheduleController::class, 'edit'])->name('schedules.edit');
    Route::put('/schedules/{schedule}', [WorkScheduleController::class, 'update'])->name('schedules.update');
    Route::delete('/schedules/bulk', [WorkScheduleController::class, 'bulkDestroy'])->name('schedules.bulk-destroy');
    Route::delete('/schedules/{schedule}', [WorkScheduleController::class, 'destroy'])->name('schedules.destroy');

    Route::get('/shifts/create', [WorkShiftController::class, 'create'])->name('shifts.create');
    Route::post('/shifts', [WorkShiftController::class, 'store'])->name('shifts.store');
    Route::get('/shifts/{shift}/edit', [WorkShiftController::class, 'edit'])->name('shifts.edit');
    Route::put('/shifts/{shift}', [WorkShiftController::class, 'update'])->name('shifts.update');
    Route::delete('/shifts/bulk', [WorkShiftController::class, 'bulkDestroy'])->name('shifts.bulk-destroy');
    Route::delete('/shifts/{shift}', [WorkShiftController::class, 'destroy'])->name('shifts.destroy');

    Route::get('/departments', [DepartmentController::class, 'index'])->name('departments.index');
    Route::get('/departments/create', [DepartmentController::class, 'create'])->name('departments.create');
    Route::post('/departments', [DepartmentController::class, 'store'])->name('departments.store');
    Route::post('/departments/quick', [DepartmentController::class, 'quickStore'])->name('departments.quick');
    Route::get('/departments/{department}', [DepartmentController::class, 'show'])->name('departments.show');
    Route::get('/departments/{department}/edit', [DepartmentController::class, 'edit'])->name('departments.edit');
    Route::put('/departments/{department}', [DepartmentController::class, 'update'])->name('departments.update');
    Route::delete('/departments/bulk', [DepartmentController::class, 'bulkDestroy'])->name('departments.bulk-destroy');
    Route::delete('/departments/{department}', [DepartmentController::class, 'destroy'])->name('departments.destroy');

    Route::get('/job-positions', [JobPositionController::class, 'index'])->name('job-positions.index');
    Route::get('/job-positions/create', [JobPositionController::class, 'create'])->name('job-positions.create');
    Route::post('/job-positions', [JobPositionController::class, 'store'])->name('job-positions.store');
    Route::post('/job-positions/quick', [JobPositionController::class, 'quickStore'])->name('job-positions.quick');
    Route::get('/job-positions/{position}', [JobPositionController::class, 'show'])->name('job-positions.show');
    Route::get('/job-positions/{position}/edit', [JobPositionController::class, 'edit'])->name('job-positions.edit');
    Route::put('/job-positions/{position}', [JobPositionController::class, 'update'])->name('job-positions.update');
    Route::delete('/job-positions/bulk', [JobPositionController::class, 'bulkDestroy'])->name('job-positions.bulk-destroy');
    Route::delete('/job-positions/{position}', [JobPositionController::class, 'destroy'])->name('job-positions.destroy');

    Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
    Route::get('/attendance/review', [AttendanceController::class, 'review'])->name('attendance.review');
    Route::get('/attendance/missed-checkouts', [MissedCheckoutController::class, 'index'])->name('attendance.missed.index');
    Route::post('/attendance/missed-checkouts/{missedCheckout}/approve', [MissedCheckoutController::class, 'approve'])->name('attendance.missed.approve');
    Route::delete('/attendance/missed-checkouts/bulk', [MissedCheckoutController::class, 'bulkDestroy'])->name('attendance.missed.bulk-destroy');
    Route::post('/attendance/missed-checkouts/{missedCheckout}/reject', [MissedCheckoutController::class, 'reject'])->name('attendance.missed.reject');
    Route::get('/attendance/manual', [AttendanceController::class, 'create'])->name('attendance.create');
    Route::post('/attendance/manual', [AttendanceController::class, 'store'])->name('attendance.store');
    Route::post('/attendance/mark-absences', [AttendanceController::class, 'markAbsences'])->name('attendance.mark-absences');
    Route::get('/attendance/{record}', [AttendanceController::class, 'show'])->name('attendance.show');
    Route::get('/attendance/{record}/justify', [AttendanceController::class, 'justifyForm'])->name('attendance.justify.form');
    Route::post('/attendance/{record}/justify', [AttendanceController::class, 'justify'])->name('attendance.justify');
    Route::post('/attendance/review/{event}/approve', [AttendanceController::class, 'approveEvent'])->name('attendance.review.approve');
    Route::delete('/attendance/review/bulk', [AttendanceController::class, 'bulkDestroyEvents'])->name('attendance.review.bulk-destroy');
    Route::delete('/attendance/review/{event}', [AttendanceController::class, 'destroyEvent'])->name('attendance.review.destroy');
    Route::delete('/attendance/bulk', [AttendanceController::class, 'bulkDestroy'])->name('attendance.bulk-destroy');
    Route::delete('/attendance/{record}', [AttendanceController::class, 'destroy'])->name('attendance.destroy');

    Route::get('/permissions', [AttendancePermissionController::class, 'index'])->name('permissions.index');
    Route::get('/permissions/create', [AttendancePermissionController::class, 'create'])->name('permissions.create');
    Route::post('/permissions', [AttendancePermissionController::class, 'store'])->name('permissions.store');
    Route::get('/permissions/{permission}', [AttendancePermissionController::class, 'show'])->name('permissions.show');
    Route::post('/permissions/{permission}/approve', [AttendancePermissionController::class, 'approve'])->name('permissions.approve');
    Route::get('/permissions/{permission}/reject', [AttendancePermissionController::class, 'rejectForm'])->name('permissions.reject.form');
    Route::post('/permissions/{permission}/reject', [AttendancePermissionController::class, 'reject'])->name('permissions.reject');
    Route::delete('/permissions/bulk', [AttendancePermissionController::class, 'bulkDestroy'])->name('permissions.bulk-destroy');
    Route::delete('/permissions/{permission}', [AttendancePermissionController::class, 'destroy'])->name('permissions.destroy');

    Route::get('/permission-types', [AttendancePermissionTypeController::class, 'index'])->name('permission-types.index');
    Route::get('/permission-types/create', [AttendancePermissionTypeController::class, 'create'])->name('permission-types.create');
    Route::post('/permission-types', [AttendancePermissionTypeController::class, 'store'])->name('permission-types.store');
    Route::get('/permission-types/{permissionType}', [AttendancePermissionTypeController::class, 'show'])->name('permission-types.show');
    Route::get('/permission-types/{permissionType}/edit', [AttendancePermissionTypeController::class, 'edit'])->name('permission-types.edit');
    Route::put('/permission-types/{permissionType}', [AttendancePermissionTypeController::class, 'update'])->name('permission-types.update');
    Route::delete('/permission-types/bulk', [AttendancePermissionTypeController::class, 'bulkDestroy'])->name('permission-types.bulk-destroy');
    Route::delete('/permission-types/{permissionType}', [AttendancePermissionTypeController::class, 'destroy'])->name('permission-types.destroy');

    Route::get('/leave-requests', [LeaveRequestController::class, 'index'])->name('leave-requests.index');
    Route::get('/leave-requests/{leave}', [LeaveRequestController::class, 'show'])->name('leave-requests.show');
    Route::get('/leave-requests/{leave}/reject', [LeaveRequestController::class, 'rejectForm'])->name('leave-requests.reject.form');
    Route::post('/leave-requests/{leave}/approve', [LeaveRequestController::class, 'approve'])->name('leave-requests.approve');
    Route::post('/leave-requests/{leave}/reject', [LeaveRequestController::class, 'reject'])->name('leave-requests.reject');
    Route::delete('/leave-requests/bulk', [LeaveRequestController::class, 'bulkDestroy'])->name('leave-requests.bulk-destroy');
    Route::delete('/leave-requests/{leave}', [LeaveRequestController::class, 'destroy'])->name('leave-requests.destroy');

    Route::get('/leave-balances', [LeaveBalanceController::class, 'index'])->name('leave-balances.index');
    Route::get('/leave-balances/charge', [LeaveBalanceController::class, 'chargeForm'])->name('leave-balances.charge.form');
    Route::post('/leave-balances/charge', [LeaveBalanceController::class, 'charge'])->name('leave-balances.charge');
    Route::get('/leave-balances/{employee}', [LeaveBalanceController::class, 'show'])->name('leave-balances.show');

    Route::get('/leave-types', [LeaveTypeController::class, 'index'])->name('leave-types.index');
    Route::get('/leave-types/create', [LeaveTypeController::class, 'create'])->name('leave-types.create');
    Route::post('/leave-types', [LeaveTypeController::class, 'store'])->name('leave-types.store');
    Route::get('/leave-types/{leaveType}', [LeaveTypeController::class, 'show'])->name('leave-types.show');
    Route::get('/leave-types/{leaveType}/edit', [LeaveTypeController::class, 'edit'])->name('leave-types.edit');
    Route::put('/leave-types/{leaveType}', [LeaveTypeController::class, 'update'])->name('leave-types.update');
    Route::delete('/leave-types/bulk', [LeaveTypeController::class, 'bulkDestroy'])->name('leave-types.bulk-destroy');
    Route::delete('/leave-types/{leaveType}', [LeaveTypeController::class, 'destroy'])->name('leave-types.destroy');

    Route::get('/holidays', [HolidayController::class, 'index'])->name('holidays.index');
    Route::get('/holidays/create', [HolidayController::class, 'create'])->name('holidays.create');
    Route::post('/holidays', [HolidayController::class, 'store'])->name('holidays.store');
    Route::get('/holidays/{holiday}', [HolidayController::class, 'show'])->name('holidays.show');
    Route::get('/holidays/{holiday}/edit', [HolidayController::class, 'edit'])->name('holidays.edit');
    Route::put('/holidays/{holiday}', [HolidayController::class, 'update'])->name('holidays.update');
    Route::delete('/holidays/bulk', [HolidayController::class, 'bulkDestroy'])->name('holidays.bulk-destroy');
    Route::delete('/holidays/{holiday}', [HolidayController::class, 'destroy'])->name('holidays.destroy');

    Route::get('/locations', [WorkLocationController::class, 'index'])->name('locations.index');
    Route::get('/locations/create', [WorkLocationController::class, 'create'])->name('locations.create');
    Route::post('/locations', [WorkLocationController::class, 'store'])->name('locations.store');
    Route::get('/locations/{location}', [WorkLocationController::class, 'show'])->name('locations.show');
    Route::get('/locations/{location}/edit', [WorkLocationController::class, 'edit'])->name('locations.edit');
    Route::put('/locations/{location}', [WorkLocationController::class, 'update'])->name('locations.update');
    Route::delete('/locations/bulk', [WorkLocationController::class, 'bulkDestroy'])->name('locations.bulk-destroy');
    Route::delete('/locations/{location}', [WorkLocationController::class, 'destroy'])->name('locations.destroy');

    Route::get('/transfers', [TransferController::class, 'index'])->name('transfers.index');
    Route::get('/transfers/history', [TransferController::class, 'history'])->name('transfers.history');
    Route::get('/transfers/create', [TransferController::class, 'create'])->name('transfers.create');
    Route::get('/transfers/locations', [EmployeeLocationController::class, 'index'])->name('transfers.locations');
    Route::post('/transfers/locations/{employee}', [EmployeeLocationController::class, 'sync'])->name('transfers.locations.sync');
    Route::post('/transfers', [TransferController::class, 'store'])->name('transfers.store');
    Route::get('/transfers/{transfer}', [TransferController::class, 'show'])->name('transfers.show');
    Route::delete('/transfers/bulk', [TransferController::class, 'bulkDestroy'])->name('transfers.bulk-destroy');
    Route::delete('/transfers/{transfer}', [TransferController::class, 'destroy'])->name('transfers.destroy');

    Route::get('/announcements', [AnnouncementController::class, 'index'])->name('announcements.index');
    Route::get('/announcements/create', [AnnouncementController::class, 'create'])->name('announcements.create');
    Route::post('/announcements', [AnnouncementController::class, 'store'])->name('announcements.store');
    Route::get('/announcements/{announcement}', [AnnouncementController::class, 'show'])->name('announcements.show');
    Route::get('/announcements/{announcement}/edit', [AnnouncementController::class, 'edit'])->name('announcements.edit');
    Route::put('/announcements/{announcement}', [AnnouncementController::class, 'update'])->name('announcements.update');
    Route::post('/announcements/{announcement}/apply', [AnnouncementController::class, 'apply'])->name('announcements.apply');
    Route::post('/announcements/{announcement}/revert', [AnnouncementController::class, 'revert'])->name('announcements.revert');
    Route::delete('/announcements/bulk', [AnnouncementController::class, 'bulkDestroy'])->name('announcements.bulk-destroy');
    Route::delete('/announcements/{announcement}', [AnnouncementController::class, 'destroy'])->name('announcements.destroy');

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/fcm', [NotificationController::class, 'updateFcm'])->name('notifications.fcm');
    Route::delete('/notifications', [NotificationController::class, 'clear'])->name('notifications.clear');
    Route::delete('/notifications/bulk', [NotificationController::class, 'bulkDestroy'])->name('notifications.bulk-destroy');
    Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy'])->name('notifications.destroy');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');

    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/create', [UserController::class, 'create'])->name('users.create');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');
    Route::get('/users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::delete('/users/bulk', [UserController::class, 'bulkDestroy'])->name('users.bulk-destroy');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

    Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
    Route::get('/roles/create', [RoleController::class, 'create'])->name('roles.create');
    Route::post('/roles', [RoleController::class, 'store'])->name('roles.store');
    Route::get('/roles/{role}/edit', [RoleController::class, 'edit'])->name('roles.edit');
    Route::put('/roles/{role}', [RoleController::class, 'update'])->name('roles.update');
    Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');
    Route::get('/audit-log', [AuditLogController::class, 'index'])->name('audit.index');
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
});
