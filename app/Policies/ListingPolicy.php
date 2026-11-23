<?php

namespace App\Policies;

use App\Enums\ListingKind;
use App\Enums\ListingState;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ListingPolicy
{
    public function update(User $user, Listing $listing): Response
    {
        if ($this->canManage($user, $listing)
            && ($listing->kind !== ListingKind::Auction || $listing->deadline->isFuture())) {
            return Response::allow();
        }

        return Response::deny('Listings cannot be edited after a bid, purchase, or auction deadline.');
    }

    public function withdraw(User $user, Listing $listing): Response
    {
        return $this->canManage($user, $listing)
            ? Response::allow()
            : Response::deny('Listings with bids or a purchase cannot be withdrawn.');
    }

    public function updateDraft(User $user, Listing $listing): Response
    {
        return $this->canManageDraft($user, $listing) && $listing->snapshot->instance->available
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function publish(User $user, Listing $listing): Response
    {
        return $this->updateDraft($user, $listing);
    }

    public function deleteDraft(User $user, Listing $listing): Response
    {
        return $this->canManageDraft($user, $listing)
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    private function canManageDraft(User $user, Listing $listing): bool
    {
        return $user->isActive()
            && $listing->state === ListingState::Draft
            && $listing->deleted_at === null
            && (string) $user->id === (string) $listing->snapshot?->instance?->user_id;
    }

    private function canManage(User $user, Listing $listing): bool
    {
        return $user->isActive()
            && $listing->state === ListingState::Active
            && $listing->deleted_at === null
            && (string) $user->id === (string) $listing->seller?->id
            && ! ($listing->bids_count ?? $listing->bids()->exists())
            && $listing->purchase === null;
    }
}
