<?php

namespace App\Providers;

use App\Models\AttendanceEvent;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Gate::before(function (User $user, string $ability): ?bool {
            return $user->hasRole('super_admin') ? true : null;
        });

        View::composer('admin.*', function ($view): void {
            if (! auth()->check()) {
                return;
            }

            $view->with([
                'navEmployeeCount' => cache()->remember('nav.employee_count', 60, fn () => Employee::query()->active()->count()),
                'navPendingLeaves' => LeaveRequest::query()->pending()->count(),
                'navRejectedCount' => AttendanceEvent::query()->whereDate('created_at', today())->where('result', 'rejected')->count(),
                'navPendingPermissions' => \App\Models\AttendancePermission::query()->pending()->count(),
                'navPendingMissed' => \App\Models\MissedCheckoutRequest::query()->pending()->count(),
            ]);
        });
    }
}
