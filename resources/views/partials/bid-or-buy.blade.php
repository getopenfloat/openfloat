{{-- The form under the item card! Sign-in link for guests, a bid form for auctions, a Buy now button for fixed prices. --}}
@use('App\Enums\ListingKind')
@use('App\Enums\ListingState')
@use('App\Support\Format')

@php
    $isAuction = $listing->kind === ListingKind::Auction;
    $available = $listing->state === ListingState::Active && $listing->deleted_at === null;
    $pending = $available && $listing->deadline?->isPast();
    $leading = $listing->leadingBid;
    $name = $listing->snapshot->observed_name;
    $minimumBid = Format::credit($leading ? $leading->amount + 1 : $listing->price);
@endphp

@if ($available && !$pending)
    @guest
        <a class="btn btn-primary" href="{{ route('login') }}">Sign in to
            {{ $isAuction ? 'bid' : 'buy' }}</a>
    @else
        @can($isAuction ? 'bid' : 'buy', $listing)
            @if ($isAuction && $leading && (string) $leading->bidder_id === (string) auth()->id())
                <p class="bg-primary/10 text-primary rounded-lg px-3 py-2 text-sm font-semibold">
                    You are the highest bidder! Currently, <x-credit :amount="$leading->amount" /> of your credit is being held.
                </p>
            @elseif ($isAuction)
                <form class="flex flex-col gap-2" method="POST" action="{{ route('listings.bid', $listing) }}"
                    data-confirm="Place this bid on {{ $name }}? Your bid is held from your credit until you are outbid or the auction ends.">
                    @csrf
                    <label class="text-sm font-medium" for="bid-amount">Your bid</label>
                    <div class="flex gap-2">
                        <input class="input min-w-0 flex-1" id="bid-amount" name="amount" type="number" step="0.01"
                            min="{{ $minimumBid }}" value="{{ $minimumBid }}" required data-bid-input>
                        <button class="btn btn-primary" type="submit" data-listing-action>Place
                            bid</button>
                    </div>
                    <p class="text-foreground-muted text-xs">Available to you
                        <x-credit :amount="auth()->user()->credit()['available']" />
                    </p>
                </form>
            @else
                <form method="POST" action="{{ route('listings.buy', $listing) }}"
                    data-confirm="Buy {{ $name }} for {{ $listing->price }}?">
                    @csrf
                    <input name="price" type="hidden" value="{{ $listing->price }}">
                    <button class="btn btn-primary w-full" type="submit" data-listing-action>Buy
                        now</button>
                    <p class="text-foreground-muted mt-2 text-xs">Available to you
                        <x-credit :amount="auth()->user()->credit()['available']" />
                    </p>
                </form>
            @endif
        @endcan
    @endguest
@endif
