<?php

namespace App\Enums;

enum ActionKind: string
{
    case CreateUser = 'create_user';
    case EditUser = 'edit_user';
    case BlockUser = 'block_user';
    case UnblockUser = 'unblock_user';
    case CloseUser = 'close_user';
    case StopListing = 'stop_listing';
    case RedactListing = 'redact_listing';
    case RedactRating = 'redact_rating';
    case ResolveReport = 'resolve_report';
}
