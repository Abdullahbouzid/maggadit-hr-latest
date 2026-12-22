<?php

namespace Database\Seeders;

use App\Models\AttendancePermissionType;
use Illuminate\Database\Seeder;

class AttendancePermissionTypeSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            ['code' => 'late-arrival', 'name_ar' => 'إذن تأخير صباحي', 'name_en' => 'Late arrival', 'category' => 'late_arrival', 'max_minutes_per_request' => 180, 'max_per_month' => 4, 'sort_order' => 1],
            ['code' => 'early-leave', 'name_ar' => 'إذن خروج مبكر', 'name_en' => 'Early leave', 'category' => 'early_leave', 'max_minutes_per_request' => 180, 'max_per_month' => 4, 'sort_order' => 2],
            ['code' => 'mid-day', 'name_ar' => 'إذن خروج خلال الدوام', 'name_en' => 'Mid-day break', 'category' => 'mid_day', 'max_minutes_per_request' => 240, 'max_per_month' => 6, 'sort_order' => 3],
            ['code' => 'official-duty', 'name_ar' => 'إذن مهمة عمل', 'name_en' => 'Official duty', 'category' => 'official_duty', 'requires_document' => true, 'max_per_month' => null, 'sort_order' => 4],
            ['code' => 'remote-work', 'name_ar' => 'إذن عمل عن بُعد', 'name_en' => 'Remote work', 'category' => 'remote_work', 'max_minutes_per_request' => 600, 'sort_order' => 5],
            ['code' => 'personal', 'name_ar' => 'إذن أمر شخصي', 'name_en' => 'Personal errand', 'category' => 'personal', 'max_minutes_per_request' => 120, 'max_per_month' => 2, 'sort_order' => 6],
        ];

        foreach ($types as $type) {
            AttendancePermissionType::query()->updateOrCreate(
                ['code' => $type['code']],
                [...$type, 'is_active' => true, 'requires_approval' => true, 'counts_as_work' => true],
            );
        }
    }
}
