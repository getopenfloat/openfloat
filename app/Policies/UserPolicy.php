<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function activeAccount(User $user): bool
    {
        return $user->isActive();
    }

    public function update(User $user, User $profile): bool
    {
        return $user->isActive() && $user->is($profile);
    }
}
