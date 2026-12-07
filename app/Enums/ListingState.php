<?php

namespace App\Enums;

enum ListingState: string
{
    case Draft = 'draft';
    case Active = 'active';
    case Ended = 'ended'; // the time has stopped or someone has bought the listing
    case Stopped = 'stopped'; // stopped by an user or the administrator
}
