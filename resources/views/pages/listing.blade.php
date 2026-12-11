@extends('layouts.app')

@section('title', $listing->snapshot->observed_name . ' | OpenFloat')

@section('content')
    <div class="mb-5">
        @include('partials.listing-breadcrumbs', ['listing' => $listing])
    </div>

    @foreach (['trade', 'listing', 'amount', 'price', 'reason'] as $field)
        @error($field)
            <x-alert type="error" class="mb-5">{{ $message }}</x-alert>
        @enderror
    @endforeach

    <div data-live-listings data-context="details" data-events-url="{{ route('listings.live.events') }}">
        @include('partials.listing-details', ['listing' => $listing])
        <p class="border-border bg-card text-foreground-muted rounded-xl border p-6" data-live-empty hidden>
            This listing is no longer available.</p>
    </div>

    @if (auth()->user()?->isActive() && $listing->snapshot->instance->user_id !== auth()->id())
        @php($alertItem = $listing->snapshot->instance->variant->item->load('variants'))
        <dialog id="price-alert" aria-labelledby="price-alert-title"
            class="border-border bg-card text-foreground backdrop:bg-background/75 m-auto w-[calc(100%-2rem)] max-w-md rounded-xl border p-6 shadow-lg">
            <form method="POST" action="{{ route('price-alerts.store') }}">
                @csrf
                <h2 class="text-lg font-semibold" id="price-alert-title">Price alert</h2>
                <p class="text-foreground-muted mb-4 mt-1 text-sm">Get a notification when
                    <strong class="text-foreground">{{ $alertItem->name }}</strong> is on sale at your price. It's now
                    <x-credit :amount="$listing->leadingBid?->amount ?? $listing->price" /> here.
                </p>
                @include('partials.price-alert-form', [
                    'item' => $alertItem,
                    'edition' => $listing->snapshot->instance->variant->edition,
                    'idPrefix' => 'price-alert',
                ])
                <div class="mt-5 flex flex-wrap justify-end gap-2">
                    <button class="btn btn-secondary" type="button" data-close-dialog>Cancel</button>
                    <button class="btn btn-primary" type="submit">Save price alert</button>
                </div>
            </form>
        </dialog>
    @endif

    @can('report', $listing)
        <form method="POST" action="{{ route('listings.report', $listing) }}">
            @csrf
            <x-confirm-dialog id="report-listing" title="Report this listing?" confirm="Send report" :action="route('listings.report', $listing)" reason
                reasonLabel="What is wrong with it?">
                An administrator will review your report. Please describe the problem.
            </x-confirm-dialog>
        </form>
    @endcan
@endsection
