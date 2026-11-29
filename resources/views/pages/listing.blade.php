@extends('layouts.app')

@section('title', $listing->snapshot->observed_name . ' | OpenFloat')

@section('content')
    <div class="mb-5">
        @include('partials.listing-breadcrumbs', ['listing' => $listing])
    </div>

    <div class="mx-auto flex max-w-sm flex-col gap-4" data-live-listings data-context="details"
        data-events-url="{{ route('listings.live.events') }}">
        <div>
            @include('partials.live-listing', ['listing' => $listing, 'linked' => false])
            <p class="border-border bg-card text-foreground-muted rounded-xl border p-6" data-live-empty hidden>
                This listing is no longer available.</p>
        </div>

        <div class="flex flex-col gap-4">
            <div class="border-border bg-card rounded-xl border p-4">
                <p class="text-foreground-muted text-xs">Seller</p>
                <a class="font-semibold hover:underline"
                    href="{{ route('profile.show', $listing->seller) }}">{{ $listing->seller->display_name }}</a>
                @if ($listing->title && $listing->title !== $listing->snapshot->observed_name)
                    <p class="text-foreground-muted mt-2 break-words text-sm">“{{ $listing->title }}”</p>
                @endif
            </div>

            @canany(['update', 'withdraw'], $listing)
                <div class="flex gap-2">
                    @can('update', $listing)
                        <a class="btn btn-secondary flex-1" href="{{ route('listings.edit', $listing) }}">Edit</a>
                    @endcan
                    @can('withdraw', $listing)
                        <form class="flex-1" method="POST" action="{{ route('listings.withdraw', $listing) }}"
                            data-confirm="Withdraw this listing? The item stays in your inventory.">
                            @csrf
                            @method('DELETE')
                            <button class="btn border-destructive/30 text-destructive hover:bg-destructive/10 w-full border"
                                type="submit">Withdraw</button>
                        </form>
                    @endcan
                </div>
            @endcanany

            <p class="border-border text-foreground-muted rounded-xl border border-dashed p-4 text-sm">
                Latest sales and similar listings: soon!</p>
        </div>
    </div>
@endsection
