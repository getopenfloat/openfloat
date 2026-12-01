@extends('layouts.app')

@section('title', $listing->snapshot->observed_name . ' | OpenFloat')

@section('content')
    <div class="mb-5">
        @include('partials.listing-breadcrumbs', ['listing' => $listing])
    </div>

    @error('trade')
        <x-alert type="error" class="mb-5">{{ $message }}</x-alert>
    @enderror
    @error('reason')
        <x-alert type="error" class="mb-5">{{ $message }}</x-alert>
    @enderror

    <div data-live-listings data-context="details" data-events-url="{{ route('listings.live.events') }}">
        @include('partials.listing-details', ['listing' => $listing])
        <p class="border-border bg-card text-foreground-muted rounded-xl border p-6" data-live-empty hidden>
            This listing is no longer available.</p>
    </div>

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
