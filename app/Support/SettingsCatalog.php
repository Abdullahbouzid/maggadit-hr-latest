<?php

namespace App\Support;

class SettingsCatalog
{
    /**
     * Human-readable label, explanation and formatter for every config('hr') key.
     *
     * @return array<string, array{title: string, description: string, items: array<int, array{key: string, label: string, help: string, type: string}>}>
     */
    public static function groups(): array
    {
        return [
            'attendance' => [
                'title' => __('إعدادات الحضور والانصراف'),
                'description' => __('تحكم في طريقة قبول البصمات، النطاق الجغرافي، والتأخير. تُطبَّق القيم على الخادم فقط.'),
                'items' => [
                    [
                        'key' => 'attendance.default_geofence_radius_m',
                        'label' => __('نطاق GPS الافتراضي (متر)'),
                        'help' => __('المسافة المسموحة حول موقع العمل عند إنشاء موقع جديد بوضع الدائرة. مثال: 100 متر للمقر الرئيسي.'),
                        'type' => 'meters',
                    ],
                    [
                        'key' => 'attendance.default_polygon_inset_m',
                        'label' => __('هامش الأمان الداخلي للمضلع (متر)'),
                        'help' => __('يُقلَّص المضلع المرسوم بهذا الهامش، ولا تُقبل البصمة إلا داخل المساحة الداخلية لتقليل أخطاء GPS عند الحدود.'),
                        'type' => 'meters',
                    ],
                    [
                        'key' => 'attendance.geofence_slack_m',
                        'label' => __('هامش دقة GPS حول نقطة المركز (متر)'),
                        'help' => __('يُضاف إلى نطاق المواقع التي تعتمد نقطة المركز فقط، لأن دائرة بنصف قطر 2–4 متر أصغر من خطأ GPS الطبيعي. القيمة المقترحة 25 متراً، ويمكن تخفيضها إلى 2–4 أمتار عند استخدام أجهزة دقيقة.'),
                        'type' => 'meters',
                    ],
                    [
                        'key' => 'attendance.use_accuracy_slack',
                        'label' => __('استخدام دقة الجهاز لهذا الهامش'),
                        'help' => __('عند التفعيل يُقبل الهامش بمقدار دقة GPS المبلّغة عن الجهاز، بحد أقصى القيمة أعلاه. عند التعطيل يُطبَّق الهامش كاملاً.'),
                        'type' => 'bool',
                    ],
                    [
                        'key' => 'attendance.absence_after_minutes',
                        'label' => __('تسجيل الغياب بعد (دقيقة)'),
                        'help' => __('إذا لم يسجل الموظف حضوره خلال هذه المدة من بداية الدوام يُسجَّل غياباً تلقائياً. القيمة الافتراضية 60 دقيقة.'),
                        'type' => 'minutes',
                    ],
                    [
                        'key' => 'attendance.require_geofence_checkout',
                        'label' => __('التحقق من الموقع عند الانصراف'),
                        'help' => __('عند التفعيل يجب أن يكون الموظف داخل النطاق الجغرافي لتسجيل الانصراف أيضاً، وليس الحضور فقط.'),
                        'type' => 'bool',
                    ],
                    [
                        'key' => 'attendance.enforce_punch_windows',
                        'label' => __('تقييد البصمات بفترة الدوام'),
                        'help' => __('يمنع تسجيل الحضور قبل بداية الدوام أو بعد انتهاء فترة السماح المحددة في جدول الدوام.'),
                        'type' => 'bool',
                    ],
                    [
                        'key' => 'attendance.allow_offday_punch',
                        'label' => __('السماح بالبصمة في يوم راحة'),
                        'help' => __('يسمح للموظف بتسجيل حضور في يوم غير مخصص للعمل (مثل الجمعة) ويُحتسب عمل إضافي.'),
                        'type' => 'bool',
                    ],
                    [
                        'key' => 'attendance.allow_mock_location',
                        'label' => __('قبول المواقع الوهمية (Mock GPS)'),
                        'help' => __('عند التعطيل تُرفض أي بصمة من تطبيق يستخدم موقعاً وهمياً وتُسجَّل المحاولة للمراجعة. يُفضَّل إبقاؤه معطلاً.'),
                        'type' => 'bool',
                    ],
                    [
                        'key' => 'attendance.max_accuracy_m',
                        'label' => __('أقصى دقة GPS مقبولة (متر)'),
                        'help' => __('إذا كانت دقة قراءة الموقع أسوأ من هذه القيمة يُنبَّه الموظف لتحسين الإشارة قبل الاعتماد.'),
                        'type' => 'meters',
                    ],
                    [
                        'key' => 'attendance.overtime_minimum_minutes',
                        'label' => __('الحد الأدنى للعمل الإضافي (دقيقة)'),
                        'help' => __('لا يُحتسب العمل الإضافي إلا إذا تجاوزت ساعات العمل هذا الحد بعد نهاية الدوام.'),
                        'type' => 'minutes',
                    ],
                    [
                        'key' => 'attendance.default_work_days',
                        'label' => __('أيام العمل الافتراضية'),
                        'help' => __('تُستخدم عند عدم وجود جدول دوام مخصص للموظف. الأحد = 0 ... السبت = 6.'),
                        'type' => 'days',
                    ],
                ],
            ],
            'leave' => [
                'title' => __('إعدادات الإجازات'),
                'description' => __('قواعد تحويل الوحدات واحتساب الأرصدة. تُطبَّق عند الشحن والخصم واعتماد الطلبات.'),
                'items' => [
                    [
                        'key' => 'leave.half_day_hours',
                        'label' => __('ساعات نصف اليوم'),
                        'help' => __('عدد ساعات نصف يوم الإجازة. تُستخدم عند اختيار وحدة «نصف يوم» في الشحن أو الطلبات.'),
                        'type' => 'hours',
                    ],
                    [
                        'key' => 'leave.balance_scale',
                        'label' => __('معامل تحويل الرصيد'),
                        'help' => __('يُستخدم لتحويل الوحدات الداخلية (دقائق) إلى أيام/ساعات في التقارير. القيمة الافتراضية 60.'),
                        'type' => 'number',
                    ],
                ],
            ],
            'brand' => [
                'title' => __('بيانات التواصل والخصوصية'),
                'description' => __('تظهر هذه البيانات في صفحة الخصوصية والدعم وفي متاجر التطبيقات.'),
                'items' => [
                    [
                        'key' => 'brand.legal_email',
                        'label' => __('البريد الرسمي للخصوصية'),
                        'help' => __('البريد الذي يستقبل طلبات الخصوصية وحذف البيانات من الموظفين.'),
                        'type' => 'text',
                    ],
                    [
                        'key' => 'brand.legal_phone',
                        'label' => __('هاتف الدعم'),
                        'help' => __('رقم يُعرض للموظفين في صفحة الدعم داخل التطبيق.'),
                        'type' => 'text',
                    ],
                ],
            ],
        ];
    }

    public static function format(mixed $value, string $type): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        return match ($type) {
            'bool' => $value ? __('مفعّل') : __('معطّل'),
            'meters' => __(':value متر', ['value' => (int) $value]),
            'minutes' => __(':value دقيقة', ['value' => (int) $value]),
            'hours' => __(':value ساعة', ['value' => (int) $value]),
            'days' => self::weekdays((array) $value),
            default => is_array($value) ? json_encode($value, JSON_UNESCAPED_UNICODE) : (string) $value,
        };
    }

    /**
     * @param  array<int, int|string>  $days
     */
    private static function weekdays(array $days): string
    {
        $names = [
            0 => __('الأحد'),
            1 => __('الاثنين'),
            2 => __('الثلاثاء'),
            3 => __('الأربعاء'),
            4 => __('الخميس'),
            5 => __('الجمعة'),
            6 => __('السبت'),
        ];

        return collect($days)->map(fn ($day) => $names[(int) $day] ?? $day)->join(__('، '));
    }
}
