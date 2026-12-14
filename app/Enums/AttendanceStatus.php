<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum AttendanceStatus: string implements HasColor, HasLabel
{
    case Present = 'present';
    case Late = 'late';
    case Absent = 'absent';
    case Leave = 'leave';
    case Holiday = 'holiday';
    case HalfDay = 'half_day';
    case Incomplete = 'incomplete';
    case Overtime = 'overtime';

    public function getLabel(): string
    {
        return __("ui.enums.attendanceStatus.{$this->value}");
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Present => 'success',
            self::Late => 'warning',
            self::Absent => 'danger',
            self::Leave => 'info',
            self::Holiday => 'gray',
            self::HalfDay => 'primary',
            self::Incomplete => 'warning',
            self::Overtime => 'primary',
        };
    }
}
