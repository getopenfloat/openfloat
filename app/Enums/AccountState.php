<?php

namespace App\Enums;

/**
 * User account lifecycle state
 */
enum AccountState: string
{
    case Invited = 'invited';
    case Active = 'active';
    case Blocked = 'blocked';
    case Closed = 'closed';
}
