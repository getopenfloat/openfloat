@extends('layouts.app')

@section('title', 'Trades | OpenFloat')

@section('content')
    @php
        // One page for both sides of a purchase. The tabs are plain links to /me/trades/bought and /me/trades/sold.
        $bought = $side === 'bought';
        $tiles = $bought
            ? [
                ['Items bought', $stats['count'], false],
                ['Credit spent', $stats['total'], true],
                ['Auctions won', $stats['auctions_won'], false],
            ]
            : [
                ['Items sold', $stats['count'], false],
                ['Credit earned', $stats['total'], true],
                [
                    'Average rating',
                    $stats['ratings']
                        ? number_format($stats['rating'], 1) . ' / 5 (' . $stats['ratings'] . ')'
                        : 'No ratings yet',
                    false,
                ],
                ['Active listings', $stats['active_listings'], false],
            ];
    @endphp

    <h1 class="mb-3 text-3xl font-bold">Trades</h1>
    <p class="text-foreground-muted mb-6">
        @if ($bought)
            Items you bought and auctions you won. Your history stays here if you resell an item. You can rate the seller
            once for each purchase.
        @else
            Items you sold and auctions you closed with a winner. The credit was added to your balance when each sale
            settled.
        @endif
    </p>

    <nav class="border-border mb-6 flex gap-1 border-b pb-2" aria-label="Trade side">
        @foreach (['bought' => 'As buyer', 'sold' => 'As seller'] as $value => $label)
            <a class="btn btn-ghost btn-sm" href="{{ route('account.trades', $value) }}"
                @if ($side === $value) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>

    <div @class([
        'mb-8 grid gap-4 sm:grid-cols-2',
        'lg:grid-cols-3' => $bought,
        'lg:grid-cols-4' => !$bought,
    ])>
        @foreach ($tiles as [$label, $value, $isCredit])
            <div class="border-border bg-card rounded-xl border p-4">
                <p class="text-foreground-muted text-sm">{{ $label }}</p>
                @if ($isCredit)
                    <x-credit class="text-2xl font-semibold" :amount="$value" />
                @else
                    <p class="text-2xl font-semibold tabular-nums">{{ $value }}</p>
                @endif
            </div>
        @endforeach
    </div>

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
