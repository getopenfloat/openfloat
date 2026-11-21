@use('App\Enums\ListingKind')

@extends('layouts.app')

@section('title', 'Edit listing | OpenFloat')

@section('content')
    <h1 class="mb-3 text-3xl font-bold">Edit listing</h1>
    <p class="text-foreground/60 mb-8">You can change the title, description, and price before any bid or purchase and before
        an auction ends. The listing type and deadline stay fixed after publication.</p>

    @error('listing')
        <x-alert type="error" class="mb-6">{{ $message }}</x-alert>
    @enderror

    <div class="grid items-start gap-8 md:grid-cols-2">
        <section class="mx-auto w-full max-w-sm" aria-label="Listed item">
            <x-item-display :instance="$listing->snapshot->instance" :snapshot="$listing->snapshot" />
        </section>
        <form class="flex flex-col gap-6" method="POST" action="{{ route('listings.update', $listing) }}" data-unsaved-form
            data-saved-values="{{ json_encode($listing->only(['title', 'price', 'description'])) }}">
            @csrf
            @method('PATCH')
            <p class="text-foreground/60 text-sm">{{ $listing->kind->label() }}
                @if ($listing->deadline)
                    · Deadline: {{ $listing->deadline->format('j M Y, H:i') }} {{ config('app.timezone') }}
                @endif
            </p>
            <x-listing-fields :listing="$listing" :is-auction="$listing->kind === ListingKind::Auction" />
            @error('kind')
                <x-alert type="error">{{ $message }}</x-alert>
            @enderror
            @error('deadline')
                <x-alert type="error">{{ $message }}</x-alert>
            @enderror
            <div class="flex flex-wrap gap-3">
                <button class="btn btn-primary" type="submit">Save changes</button>
                <a class="btn" href="{{ route('listings.show', $listing) }}" data-confirm-discard>Back to listing</a>
            </div>
        </form>
    </div>
@endsection
