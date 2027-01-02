<?php

return [
    'roles' => [
        'super_admin' => 'مدير النظام',
        'admin' => 'مدير الموارد البشرية',
        'hr_manager' => 'مسؤول شؤون الموظفين',
        'branch_manager' => 'مدير موقع العمل',
        'supervisor' => 'المشرف المباشر',
        'employee' => 'الموظف',
    ],
    'theme' => [
        'light' => 'الوضع النهاري',
        'dark' => 'الوضع الليلي',
        'toggle' => 'تبديل المظهر',
    ],
    'language' => [
        'switch' => 'English',
        'title' => 'تغيير اللغة',
    ],
    'enums' => [
        'attendanceStatus' => [
            'present' => 'حاضر',
            'late' => 'متأخر',
            'absent' => 'غائب',
            'leave' => 'إجازة',
            'holiday' => 'عطلة رسمية',
            'half_day' => 'نصف يوم',
            'incomplete' => 'دوام غير مكتمل',
            'overtime' => 'عمل إضافي',
        ],
        'employeeStatus' => [
            'active' => 'نشط',
            'suspended' => 'موقوف',
            'resigned' => 'مستقيل',
            'terminated' => 'منتهي الخدمة',
        ],
        'employmentType' => [
            'full_time' => 'دوام كامل',
            'part_time' => 'دوام جزئي',
            'contract' => 'عقد',
            'shift' => 'ورديات',
        ],
        'gender' => [
            'male' => 'ذكر',
            'female' => 'أنثى',
        ],
        'leaveRequestStatus' => [
            'pending' => 'قيد الانتظار',
            'approved' => 'معتمد',
            'rejected' => 'مرفوض',
            'cancelled' => 'ملغي',
        ],
        'missedCheckoutStatus' => [
            'pending' => 'قيد الانتظار',
            'approved' => 'معتمد',
            'rejected' => 'مرفوض',
        ],
        'permissionStatus' => [
            'pending' => 'قيد الانتظار',
            'approved' => 'معتمد',
            'rejected' => 'مرفوض',
            'cancelled' => 'ملغي',
        ],
        'leaveTransactionType' => [
            'add' => 'إضافة',
            'deduct' => 'خصم',
            'correction' => 'تصحيح',
            'accrual' => 'استحقاق',
            'carry_over' => 'ترحيل',
        ],
        'leaveAccrualMode' => [
            'yearly' => 'سنوي',
            'monthly' => 'شهري',
        ],
        'leaveUnit' => [
            'days' => 'أيام',
            'hours' => 'ساعات',
            'half_day' => 'نصف يوم',
        ],
        'workScheduleType' => [
            'fixed' => 'دوام ثابت',
            'shift' => 'ورديات',
            'flexible' => 'دوام مرن',
        ],
    ],
];
