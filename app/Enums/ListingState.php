<?php

namespace App\Enums;

enum ListingState: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Ended = 'ended';
    case Stopped = 'stopped';
}
