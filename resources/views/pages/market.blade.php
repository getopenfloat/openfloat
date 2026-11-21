@extends('layouts.app')

@section('title', 'Market, OpenFloat')

@section('content')
    <div data-market-scroll>
        <div class="grid gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4" data-market-items>
            @include('partials.market-listings', ['listings' => $listings])
            @if ($listings->isEmpty())
                <p class="border-border bg-card text-foreground-muted col-span-full rounded-xl border p-6">
                    There are no active listings right now.
                </p>
            @endif
        </div>

        @if ($listings->hasMorePages())
            <div class="h-1" data-market-scroll-trigger data-next-url="{{ $listings->nextPageUrl() }}" aria-hidden="true">
            </div>
        @endif
    </div>
@endsection
