@use('Illuminate\Support\Facades\Gate')
@use('App\Support\Format')

@props(['listing'])

@php
    $isAuction = $listing->isAuction();
    $available = $listing->isOpen() && !$listing->deadline?->isPast();
    $canTrade = $available && Gate::allows($isAuction ? 'bid' : 'buy', $listing);
    $leading = $listing->leadingBid;
    $isWinning = $isAuction && $leading && (string) $leading->bidder_id === (string) auth()->id();
    $minimumBid = Format::credit($leading ? $leading->amount + 1 : $listing->price);
@endphp

@if ($available && auth()->guest())
    <a class="btn btn-primary" href="{{ route('login') }}">Sign in to {{ $isAuction ? 'bid' : 'buy' }}</a>
@endif

@if ($canTrade && $isWinning)
    <p class="bg-primary/10 text-primary rounded-lg px-3 py-2 text-sm font-semibold">
        You are the highest bidder! Currently, <x-credit :amount="$leading->amount" /> of your credit is being held.
    </p>
@endif

@if ($canTrade && $isAuction && !$isWinning)
    <form class="flex flex-col gap-2" method="POST" action="{{ route('listings.bid', $listing) }}"
        data-confirm="Place this bid on {{ $listing->snapshot->observed_name }}? Your bid is held from your credit until you are outbid or the auction ends.">
        @csrf
        <label class="text-sm font-medium" for="bid-amount">Your bid</label>
        <div class="flex gap-2">
            <input class="input min-w-0 flex-1" id="bid-amount" name="amount" type="number" step="0.01"
                min="{{ $minimumBid }}" value="{{ $minimumBid }}" required>
            <button class="btn btn-primary" type="submit" data-listing-action>Place bid</button>
        </div>
        <p class="text-foreground-muted text-xs">Available to you <x-credit :amount="auth()->user()->credit()['available']" /></p>
    </form>
@endif

@if ($canTrade && $isAuction)
    @php($bidLimit = $listing->automaticBidLimit(auth()->id()))
    <form class="flex flex-col gap-2" method="POST" action="{{ route('listings.automatic-bid', $listing) }}">
        @csrf
        @method('PATCH')
        <x-form-field name="maximum_amount" label="Automatic bid limit (credits)" type="number" step="0.01"
            :min="$isWinning ? $leading->amount : $minimumBid" :value="old('maximum_amount', $bidLimit)" aria-describedby="automatic-bid-help" required />
        <p class="text-foreground-muted text-xs" id="automatic-bid-help">Saving can place a bid immediately. Your limit
            is private. Automatic bids use your available credit at the time.</p>
        @if ($bidLimit !== null)
            <p class="text-xs">Your limit: <x-credit :amount="$bidLimit" /> ·
                {{ $isWinning ? 'you lead at ' . $leading->amount : 'you are not leading' }}</p>
        @endif
        <p class="text-foreground-muted text-xs">Available to you <x-credit :amount="auth()->user()->credit()['available']" /></p>
        <div class="flex flex-wrap gap-2">
            <button class="btn btn-secondary btn-sm" type="submit" data-listing-action>Save bid limit</button>
            @if ($bidLimit !== null)
                <button class="btn btn-ghost btn-sm" type="submit" name="disable" value="1" formnovalidate
                    data-listing-action>Turn off</button>
            @endif
        </div>
    </form>
@endif

@if ($canTrade && !$isAuction)
    <form method="POST" action="{{ route('listings.buy', $listing) }}"
        data-confirm="Buy {{ $listing->snapshot->observed_name }} for {{ $listing->price }}?">
        @csrf
        <input name="price" type="hidden" value="{{ $listing->price }}">
        <button class="btn btn-primary w-full" type="submit" data-listing-action>Buy now</button>
        <p class="text-foreground-muted mt-2 text-xs">Available to you <x-credit :amount="auth()->user()->credit()['available']" /></p>
    </form>
@endif
