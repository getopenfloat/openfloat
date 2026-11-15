@extends('layouts.app')

@section('title', 'Market, OpenFloat')

@section('content')
    <div class="grid gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4">
        @forelse ($listings as $listing)
            <x-item-card :listing="$listing" />
        @empty
            <p class="border-border bg-card text-foreground/70 col-span-full rounded-xl border p-6">There are no
                active listings right now.</p>
        @endforelse
    </div>
    <div class="mt-6">{{ $listings->links() }}</div>
@endsection
