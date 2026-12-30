<?php

return [
    // Leaflet tile servers, tried in order until one answers. Production networks
    // sometimes block tile.openstreetmap.org; override with MAP_TILE_URLS="url1,url2".
    'map' => [
        'tiles' => array_values(array_filter(array_map('trim', explode(',', (string) env(
            'MAP_TILE_URLS',
            implode(',', [
                'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
                'https://tile.openstreetmap.de/{z}/{x}/{y}.png',
                'https://basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png',
                'https://server.arcgisonline.com/ArcGIS/rest/services/World_Street_Map/MapServer/tile/{z}/{y}/{x}',
            ])
        ))))),
    ],

    'attendance' => [
        'require_geofence_checkout' => env('ATTENDANCE_GEOFENCE_CHECKOUT', true),
        'max_accuracy_m' => env('ATTENDANCE_MAX_ACCURACY_M', 500),
        'allow_mock_location' => env('ATTENDANCE_ALLOW_MOCK_LOCATION', false),
        'default_geofence_radius_m' => env('ATTENDANCE_DEFAULT_RADIUS_M', 100),
        // Small centre circles (2–4 m) stay usable because the device GPS accuracy
        // is added on top of the radius, capped by this value.
        'use_accuracy_slack' => env('ATTENDANCE_USE_ACCURACY_SLACK', true),
        'geofence_slack_m' => (int) env('ATTENDANCE_GEOFENCE_SLACK_M', 25),
        'allow_offday_punch' => env('ATTENDANCE_ALLOW_OFFDAY_PUNCH', false),
        'enforce_punch_windows' => env('ATTENDANCE_ENFORCE_PUNCH_WINDOWS', true),
        // A record left open (no check-out) stops blocking punches after this many hours,
        // so a forgotten check-out on one day cannot lock the employee out the next day.
        'open_record_window_hours' => (int) env('ATTENDANCE_OPEN_RECORD_WINDOW_HOURS', 18),
        // How many days back an employee may report a forgotten check-out.
        'missed_checkout_lookback_days' => (int) env('ATTENDANCE_MISSED_CHECKOUT_LOOKBACK_DAYS', 14),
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
