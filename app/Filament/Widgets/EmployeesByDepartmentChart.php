<?php

namespace App\Filament\Widgets;

use App\Models\Department;
use Filament\Widgets\ChartWidget;

class EmployeesByDepartmentChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'توزيع الموظفين على الأقسام';

    protected ?string $maxHeight = '280px';

    protected int|string|array $columnSpan = 'full';

    protected function getData(): array
    {
        $departments = Department::query()
            ->withCount('employees')
            ->orderByDesc('employees_count')
            ->take(8)
            ->get();

        return [
            'datasets' => [
                [
                    'label' => 'عدد الموظفين',
                    'data' => $departments->pluck('employees_count')->all(),
                    'backgroundColor' => '#8A6BAE',
                    'borderRadius' => 6,
                ],
            ],
            'labels' => $departments->pluck('name_ar')->all(),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
