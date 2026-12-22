<?php

return [
    'attendance' => [
        'require_geofence_checkout' => env('ATTENDANCE_GEOFENCE_CHECKOUT', true),
        'max_accuracy_m' => env('ATTENDANCE_MAX_ACCURACY_M', 500),
        'allow_mock_location' => env('ATTENDANCE_ALLOW_MOCK_LOCATION', false),
        'default_geofence_radius_m' => env('ATTENDANCE_DEFAULT_RADIUS_M', 100),
        // Drawn polygons are shrunk by this margin so GPS drift at the border is not accepted.
        'default_polygon_inset_m' => (int) env('ATTENDANCE_POLYGON_INSET_M', 15),
        'allow_offday_punch' => env('ATTENDANCE_ALLOW_OFFDAY_PUNCH', false),
        'enforce_punch_windows' => env('ATTENDANCE_ENFORCE_PUNCH_WINDOWS', true),
        // Minutes after the scheduled start before the employee is recorded absent automatically.
        'absence_after_minutes' => (int) env('ATTENDANCE_ABSENCE_AFTER_MINUTES', 60),
        // Extra minutes beyond the scheduled end before any overtime is counted.
        'overtime_minimum_minutes' => (int) env('ATTENDANCE_OVERTIME_MINIMUM_MINUTES', 30),
        // Weekdays treated as working days when a schedule has no explicit day rules.
        // 0 = Sunday ... 6 = Saturday, so any day (including Friday/Saturday) can be configured.
        'default_work_days' => array_values(array_map('intval', array_filter(
            array_map('trim', explode(',', (string) env('HR_DEFAULT_WORK_DAYS', '0,1,2,3,4'))),
            fn (string $day): bool => $day !== ''
        ))),
    ],

    'brand' => [
        'legal_email' => env('LEGAL_CONTACT_EMAIL', 'support@maggadit.com'),
        'legal_phone' => env('LEGAL_CONTACT_PHONE'),
    ],

    'leave' => [
        'half_day_hours' => 4,
        'balance_scale' => 60,
    ],
];
