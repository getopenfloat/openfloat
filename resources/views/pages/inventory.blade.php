@extends('layouts.app')

@section('title', 'Inventory | OpenFloat')

@section('content')
    <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-3xl font-bold">Inventory</h1>
        <a class="btn btn-primary btn-sm" href="{{ route('inventory.new') }}">New item</a>
    </div>
    <p class="text-foreground/60 mb-3">Manage your items and create listings for the marketplace.</p>

    @error('steam')
        <x-alert type="error" class="mb-6">{{ $message }}</x-alert>
    @enderror

    @php($steam = auth()->user()->steamConnection)
    <section class="border-border bg-card mb-6 flex flex-wrap items-center justify-between gap-3 rounded-xl border p-4">
        <div>
            <h2 class="font-semibold">Steam</h2>
            @if ($steam)
                <p class="text-foreground/60 text-sm">
                    @if ($steam->last_synced_at)
                        Last synced {{ $steam->last_synced_at->diffForHumans() }}: {{ $steam->sync_detail }}
                    @else
                        Connected. Your inventory will likely sync within the next hour.
                    @endif
                </p>
            @else
                <p class="text-foreground/60 text-sm">Optional. Connect Steam and your CS2 inventory syncs automatically in
                    the background.</p>
            @endif
        </div>
        @if ($steam)
            <form method="POST" action="{{ route('steam.destroy') }}"
                data-confirm="Disconnect Steam? Your items and listings stay in OpenFloat.">
                @csrf
                @method('DELETE')
                <button class="btn btn-secondary btn-sm" type="submit">Disconnect</button>
            </form>
        @else
            <a class="btn btn-secondary btn-sm" href="{{ route('steam.redirect') }}">Connect Steam</a>
        @endif
    </section>

    <div class="grid gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4">
        @forelse ($instances as $instance)
            <x-inventory-item-card :instance="$instance" />
        @empty
            <div class="border-border bg-card col-span-full rounded-xl border p-6">
                <h2 class="mb-2 text-lg font-semibold">Your inventory is empty</h2>
                <p class="text-foreground/60 mb-4">Items you acquire will appear here.</p>
                <a class="btn btn-primary" href="{{ route('market') }}">Browse market</a>
            </div>
        @endforelse
    </div>

    <div class="mt-6">{{ $instances->links() }}</div>
@endsection
