@extends('layouts.app')

@section('title', 'Watchlist | OpenFloat')

@section('content')
    <h1 class="mb-3 text-3xl font-bold">Watchlist</h1>

    <nav class="mb-4 flex flex-wrap gap-2" aria-label="Auction views">
        <a class="btn btn-ghost btn-sm" href="{{ route('following') }}"
            @unless ($endingSoon) aria-current="page" @endunless>Following</a>
        <a class="btn btn-ghost btn-sm" href="{{ route('following', ['view' => 'ending-soon']) }}"
            @if ($endingSoon) aria-current="page" @endif>Ending soon</a>
    </nav>

    @if ($endingSoon)
        <p class="text-foreground-muted mb-8">Your auctions and auctions you’ve bid on that end in the next 24 hours.</p>
    @else
        <p class="text-foreground-muted mb-8">Auctions you follow, ending soonest first. Click the heart on any auction to
            follow or unfollow it.</p>
    @endif

    <div class="grid gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4">
        @forelse ($listings as $listing)
            <x-item-card :listing="$listing" />
        @empty
            <div class="border-border bg-card col-span-full rounded-xl border p-6">
                @if ($endingSoon)
                    <p class="text-foreground-muted">No auctions you sell or have bid on are ending in the next 24 hours.
                    </p>
                @else
                    <p class="text-foreground-muted mb-4">You are not following any auctions yet.</p>
                    <a class="btn btn-primary" href="{{ route('market') }}">Browse market</a>
                @endif
            </div>
        @endforelse
    </div>

    <div class="mt-6">{{ $listings->links() }}</div>
@endsection
