@extends('layouts.app')

@section('title', 'New item | OpenFloat')

@section('content')
    <h1 class="mb-3 text-3xl font-bold">New item</h1>
    <p class="text-foreground-muted mb-8">Search the catalogue and add an item to your inventory. Its float and pattern
        seed are generated automatically, so every copy is different.</p>

    <form class="mb-8 flex max-w-xl gap-3" method="GET" action="{{ route('inventory.new') }}" role="search">
        <label class="sr-only" for="query">Item name</label>
        <input class="input flex-1" id="query" name="query" type="search" value="{{ $query }}"
            placeholder="e.g. AK-47 | Redline" aria-describedby="query-help">
        <button class="btn btn-primary" type="submit">Search</button>
    </form>
    <p class="text-foreground-muted -mt-6 mb-8 text-sm" id="query-help">Each edition (Normal, StatTrak™, Souvenir) is
        shown separately.</p>

    @error('variant_id')
        <x-alert type="error" class="mb-8">{{ $message }}</x-alert>
    @enderror

    <ul class="grid gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4">
        @forelse ($variants as $variant)
            <li class="border-border bg-card flex flex-col rounded-xl border p-4">
                <div class="flex h-32 items-center justify-center">
                    @if ($variant->image ?: $variant->item->image)
                        <img class="h-full w-full object-contain" src="{{ $variant->image ?: $variant->item->image }}"
                            alt="" loading="lazy">
                    @endif
                </div>
                <div class="mt-3 font-semibold">{{ $variant->item->name }}</div>
                <div class="text-foreground-muted text-sm">{{ $variant->edition->label() }}</div>
                @can('activeAccount', \App\Models\User::class)
                    <form class="mt-auto pt-4" method="POST" action="{{ route('inventory.store') }}">
                        @csrf
                        <input name="variant_id" type="hidden" value="{{ $variant->id }}">
                        <button class="btn btn-secondary btn-sm w-full" type="submit">Add to inventory</button>
                    </form>
                @endcan
            </li>
        @empty
            <li class="border-border bg-card col-span-full rounded-xl border p-6">No catalogue items match
                "{{ $query }}".</li>
        @endforelse
    </ul>

    <div class="mt-6">{{ $variants->links() }}</div>
@endsection
