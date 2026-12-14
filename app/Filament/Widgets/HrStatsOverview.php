<?php

namespace App\Filament\Widgets;

use App\Enums\EmployeeStatus;
use App\Models\Department;
use App\Models\Employee;
use App\Models\WorkLocation;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class HrStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = null;

    protected function getStats(): array
    {
        $total = Employee::query()->count();
        $active = Employee::query()->where('status', EmployeeStatus::Active)->count();
        $locations = WorkLocation::query()->where('is_active', true)->count();
        $departments = Department::query()->where('is_active', true)->count();

        return [
            Stat::make('إجمالي الموظفين', (string) $total)
                ->description("{$active} على رأس العمل")
                ->descriptionIcon('heroicon-m-users')
                ->color('primary'),
            Stat::make('مواقع العمل', (string) $locations)
                ->description('مواقع نشطة')
                ->descriptionIcon('heroicon-m-map-pin')
                ->color('info'),
            Stat::make('الأقسام', (string) $departments)
                ->description('أقسام نشطة')
                ->descriptionIcon('heroicon-m-building-office-2')
                ->color('success'),
            Stat::make('الموظفون الموقوفون', (string) Employee::query()->where('status', EmployeeStatus::Suspended)->count())
                ->description('بحاجة إلى مراجعة')
                ->descriptionIcon('heroicon-m-exclamation-triangle')
                ->color('warning'),
        ];
    }
}
