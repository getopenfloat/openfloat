@extends('layouts.app')

@section('title', 'New price alert | OpenFloat')

@section('content')
    <div class="mx-auto max-w-2xl">
        <a class="text-foreground-muted hover:text-foreground mb-1 inline-flex items-center gap-1 text-sm font-medium"
            href="{{ route('price-alerts.index') }}"><x-icons.chevron class="size-4" direction="left" />Price alerts</a>
        <h1 class="mb-2 text-3xl font-bold">New price alert</h1>

        @if ($item)
            {{-- Step 2: the conditions for the chosen item. --}}
            <p class="text-foreground-muted mb-6">We'll notify you when this item is on sale at your price.</p>

            @error('alert')
                <x-alert type="error" class="mb-6">{{ $message }}</x-alert>
            @enderror

            <form class="border-border bg-card flex flex-col gap-6 rounded-xl border p-5" method="POST"
                action="{{ route('price-alerts.store') }}">
                @csrf
                <div class="flex items-center gap-4">
                    @if ($item->image)
                        <img class="size-20 shrink-0 object-contain" src="{{ $item->image }}" alt="" width="80"
                            height="80">
                    @endif
                    <div class="min-w-0 flex-1">
                        <p class="text-lg font-semibold"><x-item.name :name="$item->name" :color="$item->rarity?->color" /></p>
                        <a class="text-primary text-sm hover:underline" href="{{ route('price-alerts.create') }}">Choose
                            another item</a>
                    </div>
                </div>

                @include('partials.price-alert-form', ['item' => $item])

                <div class="flex flex-wrap gap-3">
                    <button class="btn btn-primary" type="submit">Save price alert</button>
                    <a class="btn btn-secondary" href="{{ route('price-alerts.index') }}">Cancel</a>
                </div>
            </form>
        @else
            {{-- Step 1: find the item in the catalogue. --}}
            <p class="text-foreground-muted mb-6">Search the catalogue for the item you want, then choose your price,
                float and other filters.</p>

            <form class="mb-6 flex gap-3" method="GET" action="{{ route('price-alerts.create') }}" role="search">
                <label class="sr-only" for="alert-query">Item name</label>
                <input class="input flex-1" id="alert-query" name="query" type="search" value="{{ $query }}"
                    placeholder="e.g. AK-47 | Redline" autofocus>
                <button class="btn btn-primary" type="submit">Search</button>
            </form>

            @if ($items !== null)
                <ul class="border-border bg-card divide-border divide-y overflow-hidden rounded-xl border">
                    @forelse ($items as $result)
                        <li>
                            <a class="hover:bg-foreground/5 flex items-center gap-3 px-4 py-3 transition-colors"
                                href="{{ route('price-alerts.create', ['item' => $result->id]) }}">
                                @if ($result->image)
                                    <img class="size-12 shrink-0 object-contain" src="{{ $result->image }}" alt=""
                                        width="48" height="48" loading="lazy">
                                @endif
                                <span class="min-w-0 flex-1 font-medium"><x-item.name :name="$result->name"
                                        :color="$result->rarity?->color" /></span>
                                <x-icons.chevron class="text-foreground-muted size-4 shrink-0" direction="right" />
                            </a>
                        </li>
                    @empty
                        <li class="text-foreground-muted px-4 py-6">No catalogue items match "{{ $query }}".</li>
                    @endforelse
                </ul>

                <div class="mt-6">{{ $items->links() }}</div>
            @endif
        @endif
    </div>
@endsection
