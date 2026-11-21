@use('App\Enums\AccountState')

@extends('layouts.app')

@section('title', 'Purchases | OpenFloat')

@section('content')
    <h1 class="mb-3 text-3xl font-bold">Purchases</h1>
    <p class="text-foreground/60 mb-6">Items bought and auctions won after settlement. Your history stays here if you resell
        an item. You can rate the seller once for each purchase.</p>

    <div class="grid gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4">
        @forelse ($purchases as $purchase)
            <x-item-display :instance="$purchase->listing->snapshot->instance" :snapshot="$purchase->listing->snapshot">
                <x-slot:actions>
                    <p class="text-foreground/60 text-sm">{{ $purchase->winning_bid_id ? 'Auction won' : 'Item bought' }}</p>
                    <p class="text-lg font-semibold tabular-nums">{{ $purchase->amount }} credits</p>
                </x-slot:actions>
                <p class="text-sm">Seller: <a class="font-medium hover:underline"
                        href="{{ route('profile.show', $purchase->listing->seller) }}">{{ $purchase->listing->seller->display_name }}</a>
                </p>
                <time class="text-foreground/60 text-sm" datetime="{{ $purchase->created_at->toIso8601String() }}">
                    {{ $purchase->created_at->format('j M Y, H:i') }} {{ config('app.timezone') }}
                </time>
                @if ($purchase->rating)
                    <p class="text-sm">Your rating: {{ $purchase->rating->score }}/5</p>
                    @if ($purchase->rating->redacted_at)
                        <p class="text-foreground/60 text-sm">Comment removed.</p>
                    @elseif ($purchase->rating->comment)
                        <p class="whitespace-pre-line break-words text-sm">{{ $purchase->rating->comment }}</p>
                    @endif
                @elseif (auth()->user()->state === AccountState::Active)
                    <a class="btn btn-primary btn-sm" href="{{ route('purchases.rate', $purchase) }}">Rate seller</a>
                @endif
            </x-item-display>
        @empty
            <div class="border-border bg-card col-span-full rounded-xl border p-6">
                <h2 class="mb-2 text-lg font-semibold">You have no purchases</h2>
                <p class="text-foreground/60 mb-4">Completed purchases and settled auction wins will appear here.</p>
                <a class="btn btn-primary" href="{{ route('market') }}">Browse market</a>
            </div>
        @endforelse
    </div>

    <div class="mt-6">{{ $purchases->links() }}</div>
@endsection
