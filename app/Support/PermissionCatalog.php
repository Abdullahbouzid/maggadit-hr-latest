<?php

namespace App\Support;

class PermissionCatalog
{
    /**
     * @return array<string, array<string, string>> group => [permission => label]
     */
    public static function groups(): array
    {
        return [
            __('الموظفون') => [
                'employees.view' => __('عرض الموظفين'),
                'employees.create' => __('إضافة الموظفين'),
                'employees.update' => __('تعديل الموظفين'),
                'employees.delete' => __('حذف الموظفين'),
                'employees.transfer' => __('نقل الموظفين بين المواقع'),
            ],
            __('الهيكل التنظيمي') => [
                'departments.view' => __('عرض الأقسام'),
                'departments.create' => __('إضافة الأقسام'),
                'departments.update' => __('تعديل الأقسام'),
                'departments.delete' => __('حذف الأقسام'),
                'job-positions.view' => __('عرض المسميات الوظيفية'),
                'job-positions.create' => __('إضافة المسميات الوظيفية'),
                'job-positions.update' => __('تعديل المسميات الوظيفية'),
                'job-positions.delete' => __('حذف المسميات الوظيفية'),
            ],
            __('جداول الدوام') => [
                'work-schedules.view' => __('عرض جداول الدوام'),
                'work-schedules.create' => __('إضافة جداول الدوام'),
                'work-schedules.update' => __('تعديل جداول الدوام'),
                'work-schedules.delete' => __('حذف جداول الدوام'),
                'work-schedules.assign' => __('إسناد الموظفين لجداول الدوام'),
                'work-shifts.view' => __('عرض أنواع الدوام'),
                'work-shifts.create' => __('إضافة أنواع الدوام'),
                'work-shifts.update' => __('تعديل أنواع الدوام'),
                'work-shifts.delete' => __('حذف أنواع الدوام'),
            ],
            __('مواقع العمل') => [
                'work-locations.view' => __('عرض مواقع العمل'),
                'work-locations.create' => __('إضافة مواقع العمل'),
                'work-locations.update' => __('تعديل مواقع العمل'),
                'work-locations.delete' => __('حذف مواقع العمل'),
            ],
            __('الحضور والانصراف') => [
                'attendance.view' => __('عرض سجلات الحضور'),
                'attendance.create' => __('تسجيل حضور يدوي'),
                'attendance.update' => __('تعديل سجلات الحضور'),
                'attendance.approve' => __('اعتماد الحضور اليدوي'),
                'attendance.review' => __('مراجعة المحاولات المرفوضة'),
                'attendance.approve-checkout' => __('اعتماد الانصرافات غير المسجلة'),
                'attendance.delete' => __('حذف سجلات الحضور'),
            ],
            __('الإجازات') => [
                'leave-types.view' => __('عرض أنواع الإجازات'),
                'leave-types.create' => __('إضافة أنواع الإجازات'),
                'leave-types.update' => __('تعديل أنواع الإجازات'),
                'leave-types.delete' => __('حذف أنواع الإجازات'),
                'leave-balances.view' => __('عرض أرصدة الإجازات'),
                'leave-balances.charge' => __('شحن وخصم أرصدة الإجازات'),
                'leave-requests.view' => __('عرض طلبات الإجازات'),
                'leave-requests.approve' => __('اعتماد ورفض طلبات الإجازات'),
                'leave-requests.delete' => __('حذف طلبات الإجازات'),
            ],
            __('الأذونات') => [
                'attendance-permissions.view' => __('عرض الأذونات'),
                'attendance-permissions.create' => __('إضافة الأذونات'),
                'attendance-permissions.approve' => __('اعتماد ورفض الأذونات'),
                'attendance-permissions.delete' => __('حذف الأذونات'),
                'permission-types.view' => __('عرض أنواع الأذونات'),
                'permission-types.create' => __('إضافة أنواع الأذونات'),
                'permission-types.update' => __('تعديل أنواع الأذونات'),
                'permission-types.delete' => __('حذف أنواع الأذونات'),
            ],
            __('الإعلانات') => [
                'announcements.view' => __('عرض الإعلانات'),
                'announcements.create' => __('إضافة الإعلانات'),
                'announcements.update' => __('تعديل الإعلانات وتطبيقها'),
                'announcements.delete' => __('حذف الإعلانات'),
            ],
            __('العطلات الرسمية') => [
                'holidays.view' => __('عرض العطلات الرسمية'),
                'holidays.create' => __('إضافة العطلات الرسمية'),
                'holidays.update' => __('تعديل العطلات الرسمية'),
                'holidays.delete' => __('حذف العطلات الرسمية'),
            ],
            __('التقارير') => [
                'reports.view' => __('عرض التقارير'),
                'reports.export' => __('تصدير التقارير'),
            ],
            __('إعدادات النظام') => [
                'settings.manage' => __('إدارة إعدادات النظام'),
                'users.view' => __('عرض المستخدمين'),
                'users.create' => __('إضافة المستخدمين'),
                'users.update' => __('تعديل المستخدمين'),
                'users.delete' => __('حذف المستخدمين'),
                'roles.view' => __('عرض الأدوار والصلاحيات'),
                'roles.create' => __('إضافة الأدوار'),
                'roles.update' => __('تعديل الأدوار والصلاحيات'),
                'roles.delete' => __('حذف الأدوار'),
                'audit.view' => __('عرض سجل التدقيق'),
                'notifications.send' => __('إرسال الإشعارات'),
                'notifications.delete' => __('حذف الإشعارات'),
            ],
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function all(): array
    {
        return array_keys(self::labels());
    }

    /**
     * @return array<string, string>
     */
    public static function labels(): array
    {
        return array_merge(...array_values(self::groups()));
    }

    public static function labelFor(string $permission): string
    {
        return self::labels()[$permission] ?? $permission;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public static function roles(): array
    {
        $all = self::all();

        return [
            'super_admin' => $all,
            'admin' => $all,
            'hr_manager' => array_values(array_filter($all, static fn (string $p): bool => ! str_starts_with($p, 'roles.')
                && ! str_starts_with($p, 'settings.')
                && ! in_array($p, ['users.delete', 'audit.view'], true))),
            'branch_manager' => [
                'employees.view', 'employees.update', 'employees.transfer',
                'departments.view', 'job-positions.view', 'work-locations.view',
                'work-schedules.view', 'work-shifts.view',
                'attendance.view', 'attendance.create', 'attendance.approve', 'attendance.review', 'attendance.approve-checkout',
                'leave-requests.view', 'leave-requests.approve', 'leave-balances.view',
                'attendance-permissions.view', 'attendance-permissions.create', 'attendance-permissions.approve',
                'holidays.view', 'announcements.view', 'reports.view', 'reports.export',
            ],
            'supervisor' => [
                'employees.view', 'attendance.view', 'attendance.review', 'attendance.approve-checkout',
                'leave-requests.view', 'leave-requests.approve', 'leave-balances.view',
                'attendance-permissions.view', 'attendance-permissions.approve',
                'holidays.view', 'announcements.view', 'reports.view',
            ],
            'employee' => [
                'attendance.view', 'leave-requests.view', 'leave-balances.view',
                'attendance-permissions.view', 'holidays.view', 'announcements.view',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function roleLabels(): array
    {
        return [
            'super_admin' => __('مدير النظام'),
            'admin' => __('مدير الموارد البشرية'),
            'hr_manager' => __('مسؤول شؤون الموظفين'),
            'branch_manager' => __('مدير موقع العمل'),
            'supervisor' => __('المشرف المباشر'),
            'employee' => __('الموظف'),
        ];
    }
}
