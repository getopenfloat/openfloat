<?php

namespace App\Enums;

enum ListingKind: string
{
    case Auction = 'auction';
    case FixedPrice = 'fixed_price';
}
