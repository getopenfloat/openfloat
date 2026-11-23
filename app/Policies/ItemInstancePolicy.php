<?php

namespace App\Policies;

use App\Models\ItemInstance;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ItemInstancePolicy
{
    public function createDraft(User $user, ItemInstance $instance): Response
    {
        if (! $user->isActive()) {
            return Response::deny();
        }

        return (string) $user->id === (string) $instance->user_id
            && $instance->available
            && $instance->currentSnapshot !== null
            ? Response::allow()
            : Response::denyAsNotFound();
    }
}
