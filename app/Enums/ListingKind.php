<?php

namespace App\Enums;

enum ListingKind: string
{
    case Auction = 'auction';
    case FixedPrice = 'fixed_price';

    public function label(): string
    {
        return match ($this) {
            self::Auction => 'Auction',
            self::FixedPrice => 'Fixed price',
        };
    }
}
