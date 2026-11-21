@use('App\Enums\AccountState')
@use('App\Enums\ListingKind')
@use('App\Enums\ListingState')
@use('Illuminate\Support\Str')

@extends('layouts.app')

@section('title', 'Listings | OpenFloat')

@section('content')
    <h1 class="mb-3 text-3xl font-bold">Listings</h1>
    <p class="text-foreground/60 mb-6">Your drafts and listings. Drafts are private. Open an active listing to withdraw it
        if it has no bids or purchase.</p>

    <nav class="mb-6 flex flex-wrap gap-2" aria-label="Listing status">
        @foreach (['' => 'All', 'draft' => 'Drafts', 'active' => 'Active'] as $value => $label)
            <a class="btn btn-sm {{ $status === $value ? 'btn-primary' : 'btn-ghost' }}"
                href="{{ route('listings.index', $value ? ['status' => $value] : []) }}"
                @if ($status === $value) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </nav>

    <div class="grid gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4">
        @forelse ($listings as $listing)
            @php
                $snapshot = $listing->snapshot;
                $instance = $snapshot->instance;
            @endphp
            <x-item-display :instance="$instance" :snapshot="$snapshot" :description="$listing->description">
                <x-slot:actions>
                    <div class="flex flex-wrap items-center gap-2 text-sm">
                        <span
                            class="bg-background rounded-full px-3 py-1 font-medium">{{ Str::headline($listing->state->value) }}</span>
                        <span class="text-foreground/60">{{ $listing->kind->label() }}</span>
                    </div>
                    @if ($listing->price !== null)
                        <p class="mt-2 text-sm">
                            <span
                                class="text-foreground/60">{{ $listing->kind === ListingKind::Auction ? 'Starting bid:' : 'Price:' }}</span>
                            <span class="font-semibold tabular-nums">{{ $listing->price }} credits</span>
                        </p>
                    @endif
                </x-slot:actions>
                @if ($listing->title)
                    <p class="break-words text-sm">{{ $listing->title }}</p>
                @endif
                @if ($listing->state !== ListingState::Draft)
                    <a class="btn btn-primary btn-sm" href="{{ route('listings.show', $listing) }}">View listing</a>
                @elseif (auth()->user()->state === AccountState::Active && $instance->available)
                    <a class="btn btn-primary btn-sm" href="{{ route('listing-drafts.edit', $listing) }}">Edit draft</a>
                @endif
            </x-item-display>
        @empty
            <div class="border-border bg-card col-span-full rounded-xl border p-6">
                <h2 class="mb-2 text-lg font-semibold">
                    {{ $status ? 'No listings match this filter' : 'You have no listings' }}</h2>
                <p class="text-foreground/60 mb-4">
                    {{ $status ? 'Try another status or create a listing from your inventory.' : 'Select an item from your inventory to create a listing draft.' }}
                </p>
                <a class="btn btn-primary" href="{{ route('inventory') }}">Go to inventory</a>
            </div>
        @endforelse
    </div>

    <div class="mt-6">{{ $listings->links() }}</div>
@endsection
