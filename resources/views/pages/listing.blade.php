@extends('layouts.app')

@section('title', $listing->snapshot->observed_name . ' | OpenFloat')

@section('content')
    <div class="mx-auto max-w-sm" data-live-listings data-context="details"
        data-events-url="{{ route('listings.live.events') }}">
        <p class="mb-4">Sold by <a class="font-semibold hover:underline"
                href="{{ route('profile.show', $listing->seller) }}">{{ $listing->seller->display_name }}</a></p>
        @include('partials.live-listing', ['listing' => $listing, 'linked' => false])
        <p class="border-border bg-card text-foreground-muted rounded-xl border p-6" data-live-empty hidden>
            This listing is no longer available.</p>
    </div>
@endsection
