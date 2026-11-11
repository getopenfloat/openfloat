<?php

namespace App\Enums;

enum RefreshResult: string
{
    case Pending = 'pending';
    case Complete = 'complete';
    case Partial = 'partial';
    case Private = 'private';
    case Failed = 'failed';
}
