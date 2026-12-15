@props(['listing', 'detailed' => false])

@php
    $canFollow = $listing->isAuction() && $listing->isOpen() && $listing->deadline->isFuture();
    // $following comes from a view composer in AppServiceProvider.
    $following = $canFollow && $following;
@endphp

@if ($canFollow)
    <form @class(['absolute right-1 top-1' => !$detailed]) method="POST" action="{{ route('listings.follow', $listing) }}" data-follow-form>
        @csrf
        <button class="btn btn-ghost btn-xs gap-1" type="submit" data-listing-action
            aria-label="{{ $following ? 'Unfollow auction' : 'Follow auction' }}"
            aria-pressed="{{ $following ? 'true' : 'false' }}">
            <x-icons.heart class="size-4" :filled="$following" />
            <span class="tabular-nums empty:hidden" data-follow-count>{{ $listing->followers_count ?: '' }}</span>
        </button>
    </form>
@endif
