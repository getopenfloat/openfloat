{{-- Listing page body, also re-sent by the live feed. On phones it goes item, buy or bid, then details. --}}
@php
    $snapshot = $listing->snapshot;
    $instance = $snapshot->instance;
@endphp

<div class="flex flex-col gap-6" data-live-card data-listing-id="{{ $listing->id }}"
    data-live-price="{{ $listing->isOpen() ? \App\Support\Format::credit($listing->leadingBid?->amount ?? $listing->price) : '' }}">
    <div class="grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_24rem] lg:grid-rows-[auto_1fr]">
        <section class="card flex min-w-0 flex-col gap-5 p-4" aria-label="Item">
            <x-item.image :instance="$instance" :snapshot="$snapshot" detailed />
            <x-item.wear :instance="$instance" detailed />
        </section>

        <div class="flex min-w-0 flex-col gap-6 lg:row-span-2">
            <section class="card flex flex-col gap-5 p-5 text-sm">
                <x-item.heading :instance="$instance" :snapshot="$snapshot" :title="$listing->title" detailed>
                    <x-listing.follow :listing="$listing" />
                </x-item.heading>

                @if ($listing->isOpen())
                    <x-listing.price :listing="$listing" detailed />
                    <x-listing.actions :listing="$listing" :available-credit="$availableCredit" :bid-limit="$bidLimit" />
                @else
                    <x-listing.status :listing="$listing" detailed role="status" />
                @endif

                @canany(['update', 'withdraw'], $listing)
                    <div class="flex gap-2">
                        @can('update', $listing)
                            <a class="btn flex-1" href="{{ route('listings.edit', $listing) }}">Edit</a>
                        @endcan
                        @can('withdraw', $listing)
                            <form class="flex-1" method="POST" action="{{ route('listings.withdraw', $listing) }}"
                                data-confirm="Withdraw this listing? The item stays in your inventory.">
                                @csrf
                                @method('DELETE')
                                <button class="btn w-full" type="submit">Withdraw</button>
                            </form>
                        @endcan
                    </div>
                @endcanany

                {{-- Not on your own listings: alerts never match them. The dialog is in pages/listing.blade.php. --}}
                @if (auth()->user()?->isActive() &&
                        $instance->user_id !== auth()->id() &&
                        !($listing->isOpen() && !$listing->isAuction()))
                    <button class="btn" type="button" commandfor="price-alert" command="show-modal">
                        <x-icons.bell class="size-4" />Add alert</button>
                @endif

                @include('partials.listing-seller')
            </section>

            @if ($listing->isAuction())
                @include('partials.listing-bids')
            @endif
            @include('partials.listing-item-history')
        </div>

        <div class="flex min-w-0 flex-col gap-6">
            @include('partials.listing-info')
        </div>
    </div>

    @if ($sales->isNotEmpty() || $similar->isNotEmpty())
        <div class="grid items-start gap-6 lg:grid-cols-2">
            @include('partials.listing-sales')
            @include('partials.listing-similar')
        </div>
    @endif

    @include('partials.listing-related')
</div>
