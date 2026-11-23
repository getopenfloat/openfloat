@extends('layouts.app')

@section('title', $listing->snapshot->observed_name . ' | OpenFloat')

@section('content')
    <div class="mx-auto max-w-sm" data-live-listings data-context="details"
        data-events-url="{{ route('listings.live.events') }}">
        <h1 class="mb-3 break-words text-2xl font-bold">{{ $listing->title }}</h1>
        <p class="mb-4">Sold by <a class="font-semibold hover:underline"
                href="{{ route('profile.show', $listing->seller) }}">{{ $listing->seller->display_name }}</a></p>
        @include('partials.live-listing', ['listing' => $listing, 'linked' => false])
        <p class="border-border bg-card text-foreground-muted rounded-xl border p-6" data-live-empty hidden>
            This listing is no longer available.</p>
        @can('update', $listing)
            <a class="btn mt-6" href="{{ route('listings.edit', $listing) }}">Edit listing</a>
        @endcan
        @can('withdraw', $listing)
            <form class="mt-6" method="POST" action="{{ route('listings.withdraw', $listing) }}">
                @csrf
                <p class="text-foreground/60 mb-3 text-sm">You can withdraw this listing while it has no bids or purchase.
                    The item will stay in your inventory.</p>
                <button class="btn border-destructive/30 text-destructive hover:bg-destructive/10 border"
                    type="submit">Withdraw listing</button>
            </form>
        @endcan
    </div>
@endsection
