@extends('layouts.app')

@section('title', 'Inventory | OpenFloat')

@section('content')
    <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-3xl font-bold">Inventory</h1>
        <a class="btn btn-primary btn-sm" href="{{ route('inventory.new') }}">New item</a>
    </div>
    <p class="text-foreground/60 mb-3">Manage your items and create listings for the marketplace.</p>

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
