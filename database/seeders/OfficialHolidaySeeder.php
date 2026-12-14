<?php

namespace Database\Seeders;

use App\Models\OfficialHoliday;
use Illuminate\Database\Seeder;

class OfficialHolidaySeeder extends Seeder
{
    public function run(): void
    {
        $year = (int) now()->year;

        $holidays = [
            ['name_ar' => 'عيد الفطر', 'name_en' => 'Eid al-Fitr', 'start_date' => "{$year}-03-20", 'end_date' => "{$year}-03-23", 'type' => 'religious'],
            ['name_ar' => 'عيد الأضحى', 'name_en' => 'Eid al-Adha', 'start_date' => "{$year}-05-27", 'end_date' => "{$year}-05-30", 'type' => 'religious'],
            ['name_ar' => 'يوم الشهيد', 'name_en' => 'Martyrs Day', 'start_date' => "{$year}-02-17", 'end_date' => "{$year}-02-17", 'type' => 'national'],
            ['name_ar' => 'عيد الاستقلال', 'name_en' => 'Independence Day', 'start_date' => "{$year}-12-24", 'end_date' => "{$year}-12-24", 'type' => 'national'],
            ['name_ar' => 'رأس السنة الهجرية', 'name_en' => 'Islamic New Year', 'start_date' => "{$year}-06-25", 'end_date' => "{$year}-06-25", 'type' => 'religious', 'repeats_annually' => true],
        ];

        foreach ($holidays as $holiday) {
            OfficialHoliday::query()->updateOrCreate(
                ['name_ar' => $holiday['name_ar'], 'start_date' => $holiday['start_date']],
                $holiday + ['applies_to_all_locations' => true, 'is_active' => true],
            );
        }
    }
}
