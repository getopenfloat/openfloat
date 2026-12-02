@props(['listing', 'detailed' => false])

@php
    $canFollow = $listing->isAuction() && $listing->isOpen() && $listing->deadline->isFuture();
    $following = $canFollow && (auth()->user()?->follows($listing) ?? false);
@endphp

@if ($canFollow)
    <form @class(['absolute right-0 top-0' => !$detailed]) method="POST" action="{{ route('listings.follow', $listing) }}" data-follow-form>
        @csrf
        <button class="btn btn-ghost btn-xs gap-1" type="submit" data-listing-action
            aria-label="{{ $following ? 'Unfollow auction' : 'Follow auction' }}"
            aria-pressed="{{ $following ? 'true' : 'false' }}">
            <x-icons.heart class="size-4" :filled="$following" />
            <span class="tabular-nums empty:hidden" data-follow-count>{{ $listing->followers_count ?: '' }}</span>
        </button>
    </form>
@endif
