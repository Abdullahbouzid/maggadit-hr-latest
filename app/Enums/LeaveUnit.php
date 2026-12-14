<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum LeaveUnit: string implements HasLabel
{
    case Days = 'days';
    case Hours = 'hours';
    case HalfDay = 'half_day';

    public function getLabel(): string
    {
        return __("ui.enums.leaveUnit.{$this->value}");
    }
}
