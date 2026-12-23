<?php

namespace App\Exceptions;

use RuntimeException;

class AttendanceException extends RuntimeException
{
    public function __construct(
        public readonly string $reason,
        string $message,
        public readonly array $context = [],
    ) {
        parent::__construct($message);
    }

    public static function outsideGeofence(int $distance, int $radius, ?string $locationName = null): self
    {
        $message = $locationName !== null
            ? "أنت خارج نطاق «{$locationName}». المسافة الحالية {$distance} متر والنطاق المسموح {$radius} متر."
            : "أنت خارج نطاق موقع العمل. المسافة الحالية {$distance} متر والنطاق المسموح {$radius} متر.";

        return new self(
            'outside_geofence',
            $message,
            ['distance_m' => $distance, 'radius_m' => $radius, 'location' => $locationName],
        );
    }

    public static function outsidePolygon(int $distance, ?string $locationName = null): self
    {
        $message = $locationName !== null
            ? "أنت خارج النطاق المرسوم لـ«{$locationName}». تبعد {$distance} متر عن حدود النطاق المسموح."
            : "أنت خارج نطاق موقع العمل المرسوم. تبعد {$distance} متر عن حدود النطاق المسموح.";

        return new self(
            'outside_geofence',
            $message,
            ['distance_m' => $distance, 'geofence' => 'polygon', 'location' => $locationName],
        );
    }

    public static function alreadyCheckedIn(): self
    {
        return new self('already_checked_in', __('لديك حضور مسجل دون انصراف. يجب تسجيل الانصراف أولاً.'));
    }

    public static function notCheckedIn(): self
    {
        return new self('not_checked_in', __('لا يوجد حضور مسجل اليوم لتسجيل الانصراف.'));
    }

    public static function alreadyCheckedOut(): self
    {
        return new self('already_checked_out', __('تم تسجيل الانصراف مسبقاً لهذا اليوم.'));
    }

    public static function mockLocationDetected(): self
    {
        return new self('mock_location', __('تم اكتشاف موقع وهمي (Mock Location). لا يمكن تسجيل الحضور.'));
    }

    public static function lowAccuracy(float $accuracy, float $max): self
    {
        return new self(
            'low_accuracy',
            "دقة تحديد الموقع منخفضة ({$accuracy} متر). أعد المحاولة في مكان مفتوح.",
            ['accuracy_m' => $accuracy, 'max_accuracy_m' => $max],
        );
    }

    public static function notWorkingDay(): self
    {
        return new self('not_working_day', __('اليوم ليس يوم دوام حسب جدولك. راجع إدارة الموارد البشرية إذا كان لديك دوام استثنائي.'));
    }

    public static function punchTooEarly(string $from): self
    {
        return new self(
            'punch_too_early',
            "لم يبدأ وقت البصمة بعد. يُسمح بالحضور من الساعة {$from}.",
            ['punch_in_from' => $from],
        );
    }

    public static function punchWindowClosed(string $to): self
    {
        return new self(
            'punch_window_closed',
            "انتهى وقت البصمة المسموح ({$to}). سجّل حضوراً يدوياً عبر الإدارة مع توضيح السبب.",
            ['punch_in_to' => $to],
        );
    }

    public static function punchOutWindowClosed(string $to): self
    {
        return new self(
            'punch_out_window_closed',
            "انتهى وقت بصمة الانصراف المسموح ({$to}). راجع الإدارة لتسجيل الانصراف.",
            ['punch_out_to' => $to],
        );
    }

    public static function missingLocation(): self
    {
        return new self('missing_location', __('لم يتم تحديد موقع العمل للموظف. راجع إدارة الموارد البشرية.'));
    }

    public static function locationNotAssigned(): self
    {
        return new self('location_not_assigned', __('موقع العمل المحدد غير مسند إليك. اختر أحد مواقعك المسندة.'));
    }
}
