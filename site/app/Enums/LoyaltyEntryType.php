<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum LoyaltyEntryType: string implements HasLabel
{
    case Earned = 'earned';
    case Redeemed = 'redeemed';
    case Returned = 'returned';
    case Expired = 'expired';
    case Adjusted = 'adjusted';
    case Reset = 'reset';

    public function getLabel(): string
    {
        return __('loyalty.type.'.$this->value);
    }
}
