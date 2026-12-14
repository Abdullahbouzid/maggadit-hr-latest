<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            DemoDataSeeder::class,
            LeaveTypeSeeder::class,
            OfficialHolidaySeeder::class,
            WorkScheduleSeeder::class,
            AttendanceDemoSeeder::class,
        ]);
        $this->call(NotificationSeeder::class);
    }
}
