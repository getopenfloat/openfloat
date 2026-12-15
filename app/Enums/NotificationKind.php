<?php

namespace App\Enums;

enum NotificationKind: string
{
    case NewBid = 'new_bid';
    case Ending = 'ending';
    case Ended = 'ended';
    case Deleted = 'deleted';
    case Stopped = 'stopped';
    case Winner = 'winner';
    case Purchase = 'purchase';
    case PriceAlert = 'price_alert';
}
