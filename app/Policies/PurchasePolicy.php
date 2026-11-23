<?php

namespace App\Policies;

use App\Models\Purchase;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class PurchasePolicy
{
    public function rate(User $user, Purchase $purchase): Response
    {
        if (! $user->isActive()) {
            return Response::deny();
        }

        if ((string) $user->id !== (string) $purchase->buyer_id) {
            return Response::denyAsNotFound();
        }

        return $purchase->rating === null
            ? Response::allow()
            : Response::deny('This purchase has already been rated.');
    }
}
