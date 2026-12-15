@extends('layouts.app')

@section('title', 'New item | OpenFloat')

@section('content')
    <x-page-header class="mb-8" title="New item" description="Every copy gets its own random float and pattern seed." />

    <form class="mb-8 flex max-w-xl gap-3" method="GET" action="{{ route('inventory.new') }}" role="search">
        <label class="sr-only" for="query">Item name</label>
        <input class="input flex-1" id="query" name="query" type="search" maxlength="100" value="{{ $query }}"
            placeholder="e.g. AK-47 | Redline">
        <button class="btn btn-primary" type="submit">Search</button>
    </form>

    @error('variant_id')
        <x-alert type="error" class="mb-8">{{ $message }}</x-alert>
    @enderror

    <ul class="grid gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4">
        @forelse ($variants as $variant)
            <li class="card flex flex-col p-4">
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
                        <button class="btn btn-sm w-full" type="submit">Add to inventory</button>
                    </form>
                @endcan
            </li>
        @empty
            <li class="card col-span-full p-6">No catalogue items match
                "{{ $query }}".</li>
        @endforelse
    </ul>

    <div class="mt-6">{{ $variants->links() }}</div>
@endsection
