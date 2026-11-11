<?php

namespace App\Enums;

enum ReportState: string
{
    case Open = 'open';
    case Resolved = 'resolved';
    case Dismissed = 'dismissed';
}
