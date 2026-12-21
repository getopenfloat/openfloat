@use('Illuminate\Support\Facades\Gate')
@use('App\Support\Format')

@props(['listing', 'availableCredit' => null, 'bidLimit' => null])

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
        You're the highest bidder. <x-credit :amount="$leading->amount" /> is on hold.
    </p>
@endif

@if ($canTrade && $isAuction && !$isWinning)
    @php($bidAmount = old('amount', $minimumBid))
    <form class="flex flex-col gap-2" method="POST" action="{{ route('listings.bid', $listing) }}"
        data-confirm="Bid {amount} on {{ $listing->snapshot->observed_name }}? The amount stays on hold until you're outbid or the auction ends.">
        @csrf
        <label class="text-sm font-medium" for="bid-amount">Your bid</label>
        <div class="flex gap-2">
            <input @class([
                'input min-w-0 flex-1',
                'border-destructive' => $errors->has('amount'),
            ]) id="bid-amount" name="amount" type="number" step="0.01"
                min="{{ $minimumBid }}" value="{{ is_scalar($bidAmount) ? $bidAmount : '' }}" required
                @error('amount') aria-invalid="true" aria-describedby="bid-amount-error" @enderror>
            <button class="btn btn-primary" type="submit" data-listing-action>Place bid</button>
        </div>
        @error('amount')
            <x-alert type="error" id="bid-amount-error" class="p-2 text-sm">{{ $message }}</x-alert>
        @enderror
    </form>
@endif

@if ($canTrade && $isAuction)
    @php($maximumAmount = old('maximum_amount', $bidLimit))
    <form class="flex flex-col gap-2" method="POST" action="{{ route('listings.automatic-bid', $listing) }}">
        @csrf
        @method('PATCH')
        <x-help-tip class="text-sm font-medium"
            text="We bid for you, but only as much as needed to keep the lead, up to this limit. Saving can place a bid right away. Your limit is private.">
            <label for="maximum_amount">Automatic bid limit</label>
        </x-help-tip>
        <div class="flex gap-2">
            <input @class([
                'input min-w-0 flex-1',
                'border-destructive' => $errors->has('maximum_amount'),
            ]) id="maximum_amount" name="maximum_amount" type="number" step="0.01"
                min="{{ $isWinning ? $leading->amount : $minimumBid }}"
                value="{{ is_scalar($maximumAmount) ? $maximumAmount : '' }}" required
                @error('maximum_amount') aria-invalid="true" aria-describedby="maximum_amount-error" @enderror>
            <button class="btn" type="submit" data-listing-action>Save</button>
            @if ($bidLimit !== null)
                <button class="btn btn-ghost" type="submit" name="disable" value="1" formnovalidate
                    data-listing-action>Turn off</button>
            @endif
        </div>
        @error('maximum_amount')
            <x-alert type="error" id="maximum_amount-error" class="p-2 text-sm">{{ $message }}</x-alert>
        @enderror
        @if ($bidLimit !== null)
            <p class="text-xs">Your limit: <x-credit :amount="$bidLimit" /> ·
                {{ $isWinning ? 'you lead at ' . $leading->amount : 'you are not leading' }}</p>
        @endif
    </form>
@endif

@if ($canTrade && $isAuction)
    <p class="text-foreground-muted text-xs">Available to you <x-credit :amount="$availableCredit" /></p>
@endif

@if ($canTrade && !$isAuction)
    <form method="POST" action="{{ route('listings.buy', $listing) }}"
        data-confirm="Buy {{ $listing->snapshot->observed_name }} for {{ $listing->price }}?">
        @csrf
        <input name="price" type="hidden" value="{{ $listing->price }}">
        <div class="flex gap-2">
            <button class="btn btn-primary flex-1" type="submit" data-listing-action>Buy now</button>
            <button class="btn" type="button" commandfor="price-alert" command="show-modal">
                <x-icons.bell class="size-4" />Add alert</button>
        </div>
        <p class="text-foreground-muted mt-2 text-xs">Available to you <x-credit :amount="$availableCredit" /></p>
    </form>
@endif
