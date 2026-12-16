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

    public function color(): string
    {
        return match ($this) {
            self::BlockUser, self::CloseUser, self::StopListing,
            self::RedactListing, self::RedactRating => 'bg-destructive',
            self::ResolveReport, self::UnblockUser => 'bg-primary',
            default => 'bg-info',
        };
    }
}
