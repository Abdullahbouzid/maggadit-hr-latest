<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum LeaveTransactionType: string implements HasLabel
{
    case Add = 'add';
    case Deduct = 'deduct';
    case Correction = 'correction';
    case Accrual = 'accrual';
    case CarryOver = 'carry_over';

    public function getLabel(): string
    {
        return __("ui.enums.leaveTransactionType.{$this->value}");
    }
}
