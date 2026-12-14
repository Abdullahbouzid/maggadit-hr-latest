<?php

namespace Database\Seeders;

use App\Models\Employee;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class NotificationSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Employee::query()->whereNotNull('user_id')->with('user')->get() as $employee) {
            if ($employee->user === null || $employee->user->notifications()->exists()) {
                continue;
            }

            $items = [
                ['title' => 'تم تسجيل حضورك', 'body' => 'سُجّل حضورك اليوم من موقع '.($employee->workLocation?->name_ar ?? 'العمل').' بنجاح.', 'type' => 'attendance', 'read' => true, 'days' => 1],
                ['title' => 'تنبيه تأخير', 'body' => 'تأخرت 18 دقيقة عن بداية الدوام. فترة السماح 10 دقائق.', 'type' => 'warning', 'read' => false, 'days' => 0],
                ['title' => 'عطلة رسمية قادمة', 'body' => 'عطلة عيد الاستقلال يوم 24 ديسمبر — كل المواقع.', 'type' => 'holiday', 'read' => false, 'days' => 0],
            ];

            foreach ($items as $item) {
                $employee->user->notifications()->create([
                    'id' => (string) Str::uuid(),
                    'type' => 'App\\Notifications\\HrEventNotification',
                    'data' => ['title' => $item['title'], 'body' => $item['body'], 'type' => $item['type']],
                    'read_at' => $item['read'] ? Carbon::now()->subHours(2) : null,
                    'created_at' => Carbon::now()->subDays($item['days'])->subMinutes(30),
                    'updated_at' => Carbon::now()->subDays($item['days'])->subMinutes(30),
                ]);
            }
        }
    }
}
