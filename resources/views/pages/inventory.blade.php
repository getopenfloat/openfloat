@extends('layouts.app')

@section('title', 'Inventory | OpenFloat')

@section('content')
    <h1 class="mb-3 text-3xl font-bold">Inventory</h1>
    <p class="text-foreground/60 mb-3">Items you currently own, including items listed for sale. Sold items leave your
        inventory when the sale completes.</p>
    <p class="text-foreground/60 mb-8 text-sm">Active means listed for sale; Draft means unpublished; Ended and Stopped mean
        the listing is closed.
        Not listed means there is no listing. Your active listing is shown first; otherwise, the latest listing is shown.
    </p>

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
