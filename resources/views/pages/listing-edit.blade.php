@use('App\Enums\ListingKind')

@extends('layouts.app')

@section('title', 'Edit listing | OpenFloat')

@section('content')
    <x-item-form-page title="Edit listing" :instance="$listing->snapshot->instance" :snapshot="$listing->snapshot"
        description="Editable until the first bid or purchase.">
        @error('listing')
            <x-alert type="error">{{ $message }}</x-alert>
        @enderror
        <form class="flex flex-col gap-6" method="POST" action="{{ route('listings.update', $listing) }}" data-unsaved-form
            data-saved-values="{{ json_encode($listing->only(['title', 'price', 'description'])) }}">
            @csrf
            @method('PATCH')
            <p class="text-foreground-muted text-sm">{{ $listing->kind->label() }}
                @if ($listing->deadline)
                    · Deadline: <time data-local-time
                        datetime="{{ $listing->deadline->toIso8601String() }}">{{ $listing->deadline->format('j M Y, H:i') }}
                        {{ config('app.timezone') }}</time>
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
                <a class="btn btn-ghost" href="{{ route('listings.show', $listing) }}" data-confirm-discard>Cancel</a>
            </div>
        </form>
    </x-item-form-page>
@endsection
