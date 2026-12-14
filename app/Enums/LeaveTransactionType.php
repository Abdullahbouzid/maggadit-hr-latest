<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum LeaveTransactionType: string implements HasLabel
{
    case Add = 'add';
    case Deduct = 'deduct';
    case Correction = 'correction';

    public function getLabel(): string
    {
        return __("ui.enums.leaveTransactionType.{$this->value}");
    }
}
