<?php

namespace App\Policies;

use App\Enums\ListingKind;
use App\Enums\ListingState;
use App\Models\Listing;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Auth\Authenticatable;

class ListingPolicy
{
    public function view(?Authenticatable $user, Listing $listing): Response
    {
        return $listing->state !== ListingState::Draft && $listing->deleted_at === null
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function bid(User $user, Listing $listing): Response
    {
        return $this->trade($user, $listing, ListingKind::Auction);
    }

    public function buy(User $user, Listing $listing): Response
    {
        return $this->trade($user, $listing, ListingKind::FixedPrice);
    }

    public function follow(User $user, Listing $listing): Response
    {
        if (! $user->isActive()) {
            return Response::deny();
        }

        return $listing->kind === ListingKind::Auction
            && $listing->isOpen()
            && $listing->deadline->isFuture()
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function report(User $user, Listing $listing): Response
    {
        if (! $this->view($user, $listing)->allowed()) {
            return Response::denyAsNotFound();
        }

        if (! $user->isActive()) {
            return Response::deny();
        }

        if ($listing->state !== ListingState::Active) {
            return Response::deny('Only active listings can be reported.');
        }

        return (string) $user->id === (string) $listing->seller?->id
            ? Response::deny('You cannot report your own listing.')
            : Response::allow();
    }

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
        if ($this->canManage($user, $listing)
            && ($listing->kind !== ListingKind::Auction || $listing->deadline->isFuture())) {
            return Response::allow();
        }

        return Response::deny('Listings with bids or a purchase cannot be withdrawn.');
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

    private function trade(User $user, Listing $listing, ListingKind $kind): Response
    {
        if ($listing->kind !== $kind || ! $this->view($user, $listing)->allowed()) {
            return Response::denyAsNotFound();
        }

        if (! $user->isActive()) {
            return Response::deny('Your account cannot trade right now.');
        }

        return (string) $user->id === (string) $listing->seller?->id
            ? Response::deny('You cannot trade on your own listing.')
            : Response::allow();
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
