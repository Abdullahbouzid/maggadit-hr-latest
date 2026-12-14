<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum EmploymentType: string implements HasLabel
{
    case FullTime = 'full_time';
    case PartTime = 'part_time';
    case Contract = 'contract';
    case Shift = 'shift';

    public function getLabel(): string
    {
        return __("ui.enums.employmentType.{$this->value}");
    }
}
