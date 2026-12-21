@extends('layouts.app')

@section('title', $listing->snapshot->observed_name . ' | OpenFloat')
@section('og_title', $listing->snapshot->observed_name)
@section('og_description', $listing->kind->label() . ' on OpenFloat, the Counter-Strike 2 item marketplace.')
@section('og_type', 'product')
@section('og_image', $listing->snapshot->instance->variant->image ?: $listing->snapshot->instance->variant->item->image
    ?: '')
@section('og_image_alt', $listing->snapshot->observed_name)

@section('content')
    <div class="mb-5">
        @include('partials.listing-breadcrumbs', ['listing' => $listing])
    </div>

    @foreach (['trade', 'listing', 'price'] as $field)
        @error($field)
            <x-alert type="error" class="mb-5">{{ $message }}</x-alert>
        @enderror
    @endforeach

    <div data-live-listings data-context="details" data-events-url="{{ route('listings.live.events') }}">
        @include('partials.listing-details', ['listing' => $listing])
        <p class="card text-foreground-muted p-6" data-live-empty hidden>
            This listing is no longer available.</p>
    </div>

    @if (auth()->user()?->isActive() && $listing->snapshot->instance->user_id !== auth()->id())
        @php($alertItem = $listing->snapshot->instance->variant->item->load('variants'))
        <dialog id="price-alert" aria-labelledby="price-alert-title"
            class="card text-foreground backdrop:bg-background/75 m-auto w-[calc(100%-2rem)] max-w-md p-6 shadow-lg">
            <form method="POST" action="{{ route('price-alerts.store') }}">
                @csrf
                <h2 class="text-lg font-semibold" id="price-alert-title">Price alert for this skin</h2>
                <p class="text-foreground-muted mb-4 mt-1 text-sm">Get a notification when any
                    <strong class="text-foreground">{{ $alertItem->name }}</strong> listing matching your filters is on
                    sale at your price, not just this one.
                    <span data-live-price-copy @if (!$listing->isOpen()) hidden @endif>
                        It's now <x-credit :amount="\App\Support\Format::credit($listing->leadingBid?->amount ?? $listing->price)" /> here.
                    </span>
                </p>
                @include('partials.price-alert-form', [
                    'item' => $alertItem,
                    'edition' => $listing->snapshot->instance->variant->edition,
                    'idPrefix' => 'price-alert',
                ])
                <div class="mt-5 flex flex-wrap justify-end gap-2">
                    <button class="btn" type="button" commandfor="price-alert" command="close">Cancel</button>
                    <button class="btn btn-primary" type="submit">Save price alert</button>
                </div>
            </form>
        </dialog>
    @endif

    @can('report', $listing)
        <form method="POST" action="{{ route('listings.report', $listing) }}">
            @csrf
            <x-confirm-dialog id="report-listing" title="Report this listing?" confirm="Send report" :action="route('listings.report', $listing)" reason
                reason-label="What is wrong with it?" :reason-error="$errors->first('reason')">
                An administrator will review it.
            </x-confirm-dialog>
        </form>
    @endcan
@endsection
