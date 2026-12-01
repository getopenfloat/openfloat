@extends('layouts.app')

@section('title', 'Sales | OpenFloat')

@section('content')
    @include('partials.account-tabs')

    <h1 class="mb-3 text-3xl font-bold">Sales</h1>
    <p class="text-foreground-muted mb-6">Items you sold and auctions you closed with a winner. The credit was added to your
        balance when each sale settled.</p>

    <div class="grid gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4">
        @forelse ($sales as $sale)
            <x-item-display :instance="$sale->listing->snapshot->instance" :snapshot="$sale->listing->snapshot" :href="route('listings.show', $sale->listing_id)">
                <x-slot:actions>
                    <p class="text-foreground-muted text-sm">
                        {{ $sale->winning_bid_id ? 'Auction sold' : 'Sold at fixed price' }}</p>
                    <x-credit class="text-lg font-semibold" :amount="$sale->amount" />
                </x-slot:actions>
                <p class="text-sm">Buyer:
                    @if ($sale->buyer->isActive())
                        <a class="font-medium hover:underline"
                            href="{{ route('profile.show', $sale->buyer) }}">{{ $sale->buyer->display_name }}</a>
                    @else
                        <span class="font-medium">{{ $sale->buyer->display_name }}</span>
                    @endif
                </p>
                <time class="text-foreground-muted text-sm" datetime="{{ $sale->created_at->toIso8601String() }}">
                    {{ $sale->created_at->format('j M Y, H:i') }} {{ config('app.timezone') }}
                </time>
                @if ($sale->rating)
                    <p class="text-sm">Rating received: {{ $sale->rating->score }}/5</p>
                @else
                    <p class="text-foreground-muted text-sm">Not rated yet</p>
                @endif
            </x-item-display>
        @empty
            <div class="border-border bg-card col-span-full rounded-xl border p-6">
                <h2 class="mb-2 text-lg font-semibold">You have not sold anything yet</h2>
                <p class="text-foreground-muted mb-4">Create a listing from your inventory to start selling.</p>
                <a class="btn btn-primary" href="{{ route('inventory') }}">Open inventory</a>
            </div>
        @endforelse
    </div>

    <div class="mt-6">{{ $sales->links() }}</div>
@endsection
