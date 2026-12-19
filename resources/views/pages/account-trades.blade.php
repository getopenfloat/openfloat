@extends('layouts.app')

@section('title', ($side === 'purchases' ? 'My purchases' : 'My sales') . ' | OpenFloat')

@section('content')
    @php
        // This is the view for /me/trades/purchases as well as /me/trades/sales btw
        $bought = $side === 'purchases';
    @endphp

    @include('partials.trades-tabs')

    @if ($trades->isEmpty())
        @if ($bought)
            <x-empty-state title="You have no purchases" image="empty-trades">
                <x-slot:actions><a class="btn btn-primary" href="{{ route('market') }}">Browse market</a></x-slot:actions>
            </x-empty-state>
        @else
            <x-empty-state title="You have not sold anything yet" image="empty-trades">
                <x-slot:actions><a class="btn btn-primary" href="{{ route('inventory') }}">Open inventory</a></x-slot:actions>
            </x-empty-state>
        @endif
    @else
        <x-item-rows>
            @foreach ($trades as $trade)
                @php($other = $bought ? $trade->listing->seller : $trade->buyer)
                <x-item-row :variant="$trade->listing->snapshot->instance->variant" :name="$trade->listing->snapshot->observed_name" :href="route('listings.show', $trade->listing)">
                    <p class="truncate">
                        @if ($bought)
                            {{ $trade->winning_bid_id ? 'Auction won' : 'Bought' }} from
                        @else
                            {{ $trade->winning_bid_id ? 'Auction sold' : 'Sold' }} to
                        @endif
                        @if ($other->isActive())
                            <a class="text-foreground relative font-medium hover:underline"
                                href="{{ route('profile.show', $other) }}">{{ $other->display_name }}</a>
                        @else
                            <span class="text-foreground font-medium">{{ $other->display_name }}</span>
                        @endif
                        ·
                        <time data-local-time="date" data-local-title="{{ $trade->created_at->toIso8601String() }}"
                            datetime="{{ $trade->created_at->toIso8601String() }}"
                            title="{{ $trade->created_at->format('j M Y, H:i') }} {{ config('app.timezone') }}">{{ $trade->created_at->format('j M Y') }}</time>
                    </p>
                    @if ($trade->rating?->redacted_at)
                        <p class="mt-1">Comment removed.</p>
                    @elseif ($trade->rating?->comment)
                        <p class="text-foreground mt-1 line-clamp-2 break-words">“{{ $trade->rating->comment }}”</p>
                    @endif
                    <x-slot:aside>
                        <x-credit class="text-base font-semibold" :amount="$trade->amount" />
                        @if ($trade->rating)
                            <span class="flex items-center gap-1"
                                title="{{ $bought ? 'Your rating' : 'Rating received' }}">
                                <x-icons.star class="size-3.5" />
                                <span class="font-semibold">{{ $trade->rating->score }}</span><span
                                    class="text-foreground-muted">/5</span>
                            </span>
                        @elseif ($bought && auth()->user()->can('rate', $trade))
                            <a class="text-primary relative font-semibold hover:underline"
                                href="{{ route('purchases.rate', $trade) }}">Rate seller</a>
                        @elseif (!$bought)
                            <span class="text-foreground-muted">Not rated yet</span>
                        @endif
                    </x-slot:aside>
                </x-item-row>
            @endforeach
        </x-item-rows>
    @endif

    <div class="mt-6">{{ $trades->links() }}</div>
@endsection
