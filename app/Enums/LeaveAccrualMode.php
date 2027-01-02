<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum LeaveAccrualMode: string implements HasLabel
{
    /** Full annual entitlement is credited when the year balance is created. */
    case Yearly = 'yearly';

    /** 1/12 of the annual entitlement is credited at the start of each month. */
    case Monthly = 'monthly';

    public function getLabel(): string
    {
        return __("ui.enums.leaveAccrualMode.{$this->value}");
    }
}
