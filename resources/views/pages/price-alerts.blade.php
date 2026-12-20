@extends('layouts.app')

@section('title', 'Price alerts | OpenFloat')

@section('content')
    <x-page-header title="Price alerts" description="Get a notification when an item you want is on sale at your price."
        :back="route('account.overview')">
        @can('activeAccount', \App\Models\User::class)
            @if ($alerts->isNotEmpty())
                <a class="btn btn-primary" href="{{ route('price-alerts.create') }}">
                    <x-icons.plus class="size-4" />New price alert</a>
            @endif
        @endcan
    </x-page-header>

    @if ($alerts->isEmpty())
        <x-empty-state title="You have no price alerts" image="empty-watchlist">
            Choose an item, your maximum price and, if you like, a float range or pattern. We'll tell you when one goes
            on sale.
            @can('activeAccount', \App\Models\User::class)
                <x-slot:actions>
                    <a class="btn btn-primary" href="{{ route('price-alerts.create') }}">New price alert</a>
                </x-slot:actions>
            @endcan
        </x-empty-state>
    @else
        <ul class="flex flex-col gap-4">
            @foreach ($alerts as $alert)
                @php
                    ['count' => $count, 'cheapest' => $cheapest] = $matches[$alert->id];
                @endphp
                <li class="card flex flex-col gap-4 p-5 sm:flex-row sm:items-start">
                    @if ($alert->item->image)
                        <img class="size-20 shrink-0 object-contain max-sm:self-center" src="{{ $alert->item->image }}"
                            alt="" width="80" height="80" loading="lazy">
                    @endif

                    <div class="min-w-0 flex-1">
                        <h2 class="font-semibold"><x-item.name :name="$alert->item->name" :color="$alert->item->rarity?->color" /></h2>
                        <p class="mt-1 flex flex-wrap items-center gap-1.5 text-sm">
                            <span class="font-semibold">At most <x-credit :amount="$alert->max_price" /></span>
                            @foreach ($alert->conditions() as $condition)
                                <span class="badge">{{ $condition }}</span>
                            @endforeach
                        </p>

                        <div class="mt-3 text-sm">
                            @if ($count === 0)
                                <p class="text-foreground-muted">Nothing on sale at this price right now.</p>
                            @else
                                <p class="text-primary font-medium">
                                    {{ $count . ' ' . Str::plural('listing', $count) . ' on sale now' }}</p>
                                <ul class="mt-1 flex flex-col gap-1">
                                    @foreach ($cheapest as $listing)
                                        <li>
                                            <a class="hover:underline" href="{{ route('listings.show', $listing) }}">
                                                {{ $listing->snapshot->observed_name }}
                                                · <x-credit :amount="$listing->current_price" />
                                                · {{ $listing->isAuction() ? 'Auction' : 'Buy now' }}
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    </div>

                    <form class="shrink-0" method="POST" action="{{ route('price-alerts.destroy', $alert->id) }}"
                        data-confirm="Delete this price alert? You won't be notified about this item anymore.">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-sm" type="submit">Delete</button>
                    </form>
                </li>
            @endforeach
        </ul>
    @endif
@endsection
