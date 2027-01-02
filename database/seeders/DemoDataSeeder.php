<?php

namespace Database\Seeders;

use App\Enums\EmployeeStatus;
use App\Enums\EmploymentType;
use App\Enums\Gender;
use App\Enums\WorkScheduleType;
use App\Models\Department;
use App\Models\Employee;
use App\Models\JobPosition;
use App\Models\User;
use App\Models\WorkLocation;
use App\Models\WorkSchedule;
use App\Models\WorkShift;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $locations = $this->locations();
        [$departments, $positions] = $this->orgStructure();
        [$fixed, $shift] = $this->schedules();
        $this->employees($locations, $departments, $positions, $fixed, $shift);
    }

    /**
     * @return array<string, WorkLocation>
     */
    private function locations(): array
    {
        $rows = [
            ['HQ', 'المقر الرئيسي', 'طرابلس', 'طريق السور، طرابلس', 32.8872000, 13.1913000, 100],
            ['BR-1', 'فرع مصراتة', 'مصراتة', 'المنطقة الصناعية، مصراتة', 32.3754000, 15.0925000, 200],
            ['BR-2', 'فرع بنغازي', 'بنغازي', 'شارع دبي، بنغازي', 32.1167000, 20.0667000, 150],
        ];

        $locations = [];

        foreach ($rows as [$code, $name, $city, $address, $lat, $lng, $radius]) {
            $locations[$code] = WorkLocation::query()->updateOrCreate(
                ['code' => $code],
                [
                    'name_ar' => $name,
                    'name_en' => $code,
                    'city' => $city,
                    'address' => $address,
                    'latitude' => $lat,
                    'longitude' => $lng,
                    'geofence_radius_m' => $radius,
                    'is_active' => true,
                ],
            );
        }

        return $locations;
    }

    /**
     * @return array{0: array<string, Department>, 1: array<string, JobPosition>}
     */
    private function orgStructure(): array
    {
        $departmentRows = [
            'EXEC' => 'الإدارة العليا',
            'HR' => 'الموارد البشرية',
            'PROD' => 'الإنتاج',
            'QA' => 'الجودة',
            'SALES' => 'المبيعات',
            'FIN' => 'المالية',
            'IT' => 'تقنية المعلومات',
        ];

        $departments = [];

        foreach ($departmentRows as $code => $name) {
            $departments[$code] = Department::query()->updateOrCreate(
                ['code' => $code],
                ['name_ar' => $name, 'name_en' => $code, 'is_active' => true],
            );
        }

        $positionRows = [
            ['GM', 'المدير العام', 'EXEC'],
            ['HR-MGR', 'مدير الموارد البشرية', 'HR'],
            ['HR-SPEC', 'أخصائي شؤون موظفين', 'HR'],
            ['PROD-SUP', 'مشرف إنتاج', 'PROD'],
            ['OPR', 'عامل إنتاج', 'PROD'],
            ['QA-SPEC', 'أخصائي جودة', 'QA'],
            ['ACC', 'محاسب', 'FIN'],
            ['SALES-REP', 'مندوب مبيعات', 'SALES'],
            ['IT-SPEC', 'أخصائي تقنية معلومات', 'IT'],
        ];

        $positions = [];

        foreach ($positionRows as [$code, $title, $department]) {
            $positions[$code] = JobPosition::query()->updateOrCreate(
                ['code' => $code],
                [
                    'title_ar' => $title,
                    'title_en' => $code,
                    'department_id' => $departments[$department]->id,
                    'is_active' => true,
                ],
            );
        }

        return [$departments, $positions];
    }

    /**
     * @return array{0: WorkSchedule, 1: WorkSchedule}
     */
    private function schedules(): array
    {
        $fixed = WorkSchedule::query()->updateOrCreate(
            ['name' => 'الدوام الرسمي'],
            [
                'type' => WorkScheduleType::Fixed,
                'daily_hours' => 8,
                'work_days' => [0, 1, 2, 3, 4],
                'start_time' => '08:00:00',
                'end_time' => '16:00:00',
                'grace_minutes' => 15,
                'break_minutes' => 60,
                'is_default' => true,
                'is_active' => true,
            ],
        );

        $shift = WorkSchedule::query()->updateOrCreate(
            ['name' => 'ورديات الإنتاج'],
            [
                'type' => WorkScheduleType::Shift,
                'daily_hours' => 8,
                'work_days' => [0, 1, 2, 3, 4, 5],
                'start_time' => '08:00:00',
                'end_time' => '16:00:00',
                'grace_minutes' => 10,
                'break_minutes' => 30,
                'is_default' => false,
                'is_active' => true,
            ],
        );

        foreach ([['الوردية الصباحية', '08:00:00', '16:00:00', false], ['الوردية المسائية', '16:00:00', '00:00:00', true], ['الوردية الليلية', '00:00:00', '08:00:00', false]] as [$name, $start, $end, $crosses]) {
            WorkShift::query()->updateOrCreate(
                ['work_schedule_id' => $shift->id, 'name' => $name],
                ['start_time' => $start, 'end_time' => $end, 'crosses_midnight' => $crosses, 'is_active' => true],
            );
        }

        return [$fixed, $shift];
    }

    /**
     * @param  array<string, WorkLocation>  $locations
     * @param  array<string, Department>  $departments
     * @param  array<string, JobPosition>  $positions
     */
    private function employees(array $locations, array $departments, array $positions, WorkSchedule $fixed, WorkSchedule $shift): void
    {
        $rows = [
            ['MGD-0001', 'سارة المهدي', 'Sara Almahdi', 'HR-MGR', 'HR', 'HQ', 'female', 'hr@maggadit.ly'],
            ['MGD-0002', 'خالد الفيتوري', 'Khaled Alfitouri', 'HR-SPEC', 'HR', 'HQ', 'male', 'hr.manager@maggadit.ly'],
            ['MGD-0003', 'عمر الزوي', 'Omar Alzawi', 'PROD-SUP', 'PROD', 'BR-1', 'male', 'branch@maggadit.ly'],
            ['MGD-0004', 'نور الشريف', 'Nour Alsharif', 'QA-SPEC', 'QA', 'BR-1', 'female', 'supervisor@maggadit.ly'],
            ['MGD-0005', 'أحمد بن علي', 'Ahmed Ben Ali', 'OPR', 'PROD', 'HQ', 'male', 'employee@maggadit.ly'],
            ['MGD-0006', 'فاطمة العبيدي', 'Fatima Alobaidi', 'ACC', 'FIN', 'HQ', 'female', null],
            ['MGD-0007', 'يوسف القمودي', 'Yousef Algomati', 'OPR', 'PROD', 'BR-2', 'male', null],
            ['MGD-0008', 'مريم بن سعيد', 'Mariam Ben Said', 'SALES-REP', 'SALES', 'BR-2', 'female', null],
            ['MGD-0009', 'علي الشلوي', 'Ali Alshalwi', 'OPR', 'PROD', 'BR-1', 'male', null],
            ['MGD-0010', 'هدى المقريف', 'Huda Almagrif', 'IT-SPEC', 'IT', 'HQ', 'female', null],
            ['MGD-0011', 'سالم الدرسي', 'Salem Aldarsi', 'OPR', 'PROD', 'BR-2', 'male', null],
            ['MGD-0012', 'آمنة الكيلاني', 'Amna Alkilani', 'SALES-REP', 'SALES', 'BR-1', 'female', null],
        ];

        foreach ($rows as $index => [$number, $nameAr, $nameEn, $position, $department, $location, $gender, $email]) {
            $user = $email ? User::query()->where('email', $email)->first() : null;
            $isShift = in_array($location, ['BR-1', 'BR-2'], true) && $department === 'PROD';

            $employee = Employee::query()->updateOrCreate(
                ['employee_number' => $number],
                [
                    'user_id' => $user?->id,
                    'full_name_ar' => $nameAr,
                    'full_name_en' => $nameEn,
                    'phone' => '091'.str_pad((string) (3000000 + $index), 7, '0', STR_PAD_LEFT),
                    'email' => $email,
                    'gender' => $gender === 'male' ? Gender::Male : Gender::Female,
                    'hire_date' => now()->subMonths(18 - $index)->toDateString(),
                    'department_id' => $departments[$department]->id,
                    'job_position_id' => $positions[$position]->id,
                    'work_location_id' => $locations[$location]->id,
                    'work_schedule_id' => $isShift ? $shift->id : $fixed->id,
                    'employment_type' => $isShift ? EmploymentType::Shift : EmploymentType::FullTime,
                    'daily_hours' => 8,
                    'work_days' => $isShift ? [0, 1, 2, 3, 4, 5] : [0, 1, 2, 3, 4],
                    'start_time' => '08:00:00',
                    'end_time' => '16:00:00',
                    'grace_minutes' => 15,
                    'status' => EmployeeStatus::Active,
                ],
            );

            $employee->locations()->syncWithoutDetaching([
                $locations[$location]->id => ['is_primary' => true],
            ]);
        }

        $branchManager = Employee::query()->where('employee_number', 'MGD-0003')->value('id');
        $hrSpecialist = Employee::query()->where('employee_number', 'MGD-0002')->value('id');

        $managers = [
            'MGD-0005' => $branchManager,
            'MGD-0007' => $branchManager,
            'MGD-0009' => $branchManager,
            'MGD-0011' => $branchManager,
            'MGD-0006' => $hrSpecialist,
            'MGD-0008' => $hrSpecialist,
            'MGD-0010' => $hrSpecialist,
            'MGD-0012' => $hrSpecialist,
        ];

        foreach ($managers as $number => $managerId) {
            if ($managerId !== null) {
                Employee::query()->where('employee_number', $number)->update(['manager_id' => $managerId]);
            }
        }
    }
}
