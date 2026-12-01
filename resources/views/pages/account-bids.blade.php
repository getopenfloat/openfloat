@use('App\Enums\ListingState')
@use('Illuminate\Support\Str')

@extends('layouts.app')

@section('title', 'My bids | OpenFloat')

@section('content')
    <h1 class="mb-3 text-3xl font-bold">My bids</h1>
    <p class="text-foreground-muted mb-6">Every auction you bid on, most recent bid first. Credit for a leading bid stays on
        hold until you are outbid or the auction ends.</p>

    <div class="mb-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ([
            'Bids placed' => $stats['bids'],
            'Auctions joined' => $stats['joined'],
            'Auctions won' => $stats['won'],
            'Win rate' => $stats['joined'] ? round(($stats['won'] / $stats['joined']) * 100) . '%' : 'No auctions yet',
        ] as $label => $value)
            <div class="border-border bg-card rounded-xl border p-4">
                <p class="text-foreground-muted text-sm">{{ $label }}</p>
                <p class="text-2xl font-semibold tabular-nums">{{ $value }}</p>
            </div>
        @endforeach
    </div>

    <div class="grid gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4">
        @forelse ($listings as $listing)
            @php
                // Where do I stand on this auction?
                $me = auth()->id();
                [$status, $colour] = match (true) {
                    $listing->state === ListingState::Active && $listing->leadingBid?->bidder_id === $me => [
                        'Leading',
                        'bg-success/15',
                    ],
                    $listing->state === ListingState::Active => ['Outbid', 'bg-amber-500/20'],
                    $listing->purchase?->buyer_id === $me => ['Won', 'bg-success/15'],
                    $listing->state === ListingState::Stopped => ['Stopped', 'bg-secondary'],
                    default => ['Lost', 'bg-destructive/15'],
                };
            @endphp
            <x-item-display :instance="$listing->snapshot->instance" :snapshot="$listing->snapshot" :href="route('listings.show', $listing)">
                <x-slot:actions>
                    <span
                        class="{{ $colour }} inline-block rounded-full px-2 py-1 text-xs font-medium">{{ $status }}</span>
                </x-slot:actions>
                <p class="flex items-center justify-between text-sm">
                    <span class="text-foreground-muted">Your top bid</span>
                    <x-credit class="font-semibold" :amount="$listing->my_top_bid" />
                </p>
                <p class="flex items-center justify-between text-sm">
                    <span class="text-foreground-muted">Highest bid</span>
                    <x-credit :amount="$listing->leadingBid?->amount ?? $listing->my_top_bid" />
                </p>
                <p class="text-foreground-muted text-sm">{{ $listing->bids_count }}
                    {{ Str::plural('bid', $listing->bids_count) }} in total</p>
            </x-item-display>
        @empty
            <div class="border-border bg-card col-span-full rounded-xl border p-6">
                <h2 class="mb-2 text-lg font-semibold">You have not bid on anything yet</h2>
                <p class="text-foreground-muted mb-4">Auctions you bid on will appear here with your position.</p>
                <a class="btn btn-primary" href="{{ route('market', ['kind' => 'auction']) }}">Browse auctions</a>
            </div>
        @endforelse
    </div>

    <div class="mt-6">{{ $listings->links() }}</div>
@endsection
