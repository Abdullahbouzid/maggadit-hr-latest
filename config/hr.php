<?php

return [
    'attendance' => [
        'require_geofence_checkout' => env('ATTENDANCE_GEOFENCE_CHECKOUT', true),
        'max_accuracy_m' => env('ATTENDANCE_MAX_ACCURACY_M', 500),
        'allow_mock_location' => env('ATTENDANCE_ALLOW_MOCK_LOCATION', false),
        'default_geofence_radius_m' => env('ATTENDANCE_DEFAULT_RADIUS_M', 100),
        'allow_offday_punch' => env('ATTENDANCE_ALLOW_OFFDAY_PUNCH', false),
        'enforce_punch_windows' => env('ATTENDANCE_ENFORCE_PUNCH_WINDOWS', true),
    ],

    'leave' => [
        'half_day_hours' => 4,
        'balance_scale' => 60,
    ],
];
