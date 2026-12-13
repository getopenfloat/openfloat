<?php

namespace App\Enums;

enum MovementKind: string
{
    case TopUp = 'top_up';
    case PurchaseDebit = 'purchase_debit';
    case PurchaseCredit = 'purchase_credit';

    public function label(): string
    {
        return match ($this) {
            self::TopUp => 'Top-up',
            self::PurchaseDebit => 'Purchase',
            self::PurchaseCredit => 'Sale',
        };
    }
}
