@extends('layouts.app')

@section('title', 'Following | OpenFloat')

@section('content')
    <h1 class="mb-3 text-3xl font-bold">Following</h1>
    <p class="text-foreground-muted mb-8">Auctions you follow, ending soonest first. Click the heart on any auction to
        follow or unfollow it.</p>

    <div class="grid gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4">
        @forelse ($listings as $listing)
            <x-item-card :listing="$listing" />
        @empty
            <div class="border-border bg-card col-span-full rounded-xl border p-6">
                <p class="text-foreground-muted mb-4">You are not following any auctions yet.</p>
                <a class="btn btn-primary" href="{{ route('market') }}">Browse market</a>
            </div>
        @endforelse
    </div>

    <div class="mt-6">{{ $listings->links() }}</div>
@endsection
