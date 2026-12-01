@extends('layouts.app')

@section('title', 'Trades | OpenFloat')

@section('content')
    @php
        // One view for both sides of a purchase: /me/trades/purchases and /me/trades/sales.
        $bought = $side === 'purchases';
    @endphp

    @include('partials.trades-tabs')

    <p class="text-foreground-muted mb-6">
        @if ($bought)
            Items you bought and auctions you won. Your history stays here if you resell an item. You can rate the seller
            once for each purchase.
        @else
            Items you sold and auctions you closed with a winner. The credit was added to your balance when each sale
            settled.
        @endif
    </p>
    <div class="grid gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4">
        @forelse ($trades as $trade)
            @php
                // The other person in the trade.
                $other = $bought ? $trade->listing->seller : $trade->buyer;
            @endphp
            <x-item-display :instance="$trade->listing->snapshot->instance" :snapshot="$trade->listing->snapshot">
                <x-slot:actions>
                    <p class="text-foreground-muted text-sm">
                        @if ($bought)
                            {{ $trade->winning_bid_id ? 'Auction won' : 'Item bought' }}
                        @else
                            {{ $trade->winning_bid_id ? 'Auction sold' : 'Sold at fixed price' }}
                        @endif
                    </p>
                    <x-credit class="text-lg font-semibold" :amount="$trade->amount" />
                </x-slot:actions>
                <p class="text-sm">{{ $bought ? 'Seller' : 'Buyer' }}:
                    @if ($other->isActive())
                        <a class="font-medium hover:underline"
                            href="{{ route('profile.show', $other) }}">{{ $other->display_name }}</a>
                    @else
                        <span class="font-medium">{{ $other->display_name }}</span>
                    @endif
                </p>
                <time class="text-foreground-muted text-sm" datetime="{{ $trade->created_at->toIso8601String() }}">
                    {{ $trade->created_at->format('j M Y, H:i') }} {{ config('app.timezone') }}
                </time>
                @if ($trade->rating)
                    <p class="text-sm">{{ $bought ? 'Your rating' : 'Rating received' }}: {{ $trade->rating->score }}/5
                    </p>
                    @if ($trade->rating->redacted_at)
                        <p class="text-foreground-muted text-sm">Comment removed.</p>
                    @elseif ($trade->rating->comment)
                        <p class="whitespace-pre-line break-words text-sm">{{ $trade->rating->comment }}</p>
                    @endif
                @elseif ($bought && auth()->user()->can('rate', $trade))
                    <a class="btn btn-primary btn-sm" href="{{ route('purchases.rate', $trade) }}">Rate seller</a>
                @elseif (!$bought)
                    <p class="text-foreground-muted text-sm">Not rated yet</p>
                @endif
            </x-item-display>
        @empty
            <div class="border-border bg-card col-span-full rounded-xl border p-6">
                @if ($bought)
                    <h2 class="mb-2 text-lg font-semibold">You have no purchases</h2>
                    <p class="text-foreground-muted mb-4">Completed purchases and settled auction wins will appear here.</p>
                    <a class="btn btn-primary" href="{{ route('market') }}">Browse market</a>
                @else
                    <h2 class="mb-2 text-lg font-semibold">You have not sold anything yet</h2>
                    <p class="text-foreground-muted mb-4">Create a listing from your inventory to start selling.</p>
                    <a class="btn btn-primary" href="{{ route('inventory') }}">Open inventory</a>
                @endif
            </div>
        @endforelse
    </div>

    <div class="mt-6">{{ $trades->links() }}</div>
@endsection
