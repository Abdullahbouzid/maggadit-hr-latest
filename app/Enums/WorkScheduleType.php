<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum WorkScheduleType: string implements HasLabel
{
    case Fixed = 'fixed';
    case Shift = 'shift';
    case Flexible = 'flexible';

    public function getLabel(): string
    {
        return __("ui.enums.workScheduleType.{$this->value}");
    }
}
