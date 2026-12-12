@extends('layouts.app')

@section('title', 'My watchlist | OpenFloat')

@section('content')
    <x-page-header title="My watchlist" :back="route('account.overview')" />

    <x-tabs class="mb-6" label="Auction views" :tabs="[
        ['Following', route('following'), !$endingSoon],
        ['Ending soon', route('following', ['view' => 'ending-soon']), $endingSoon],
    ]" />

    <div class="grid gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4">
        @forelse ($listings as $listing)
            <x-item-card :listing="$listing" />
        @empty
            @if ($endingSoon)
                <x-empty-state class="col-span-full" title="Nothing ends in the next 24 hours" image="empty-watchlist" />
            @else
                <x-empty-state class="col-span-full" title="Your watchlist is empty" image="empty-watchlist">
                    Tap the heart on an auction to follow it.
                    <x-slot:actions><a class="btn btn-primary" href="{{ route('market') }}">Browse
                            market</a></x-slot:actions>
                </x-empty-state>
            @endif
        @endforelse
    </div>

    <div class="mt-6">{{ $listings->links() }}</div>
@endsection
