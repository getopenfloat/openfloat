<?php

namespace App\Enums;

enum MovementKind: string
{
    case TopUp = 'top_up';
    case PurchaseDebit = 'purchase_debit';
    case PurchaseCredit = 'purchase_credit';
}
