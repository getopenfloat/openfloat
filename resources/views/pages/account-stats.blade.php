@use('App\Support\Format')

@extends('layouts.app')

@section('title', 'Statistics | OpenFloat')

@section('content')
    @include('partials.account-tabs')

    <h1 class="mb-3 text-3xl font-bold">Statistics</h1>
    <p class="text-foreground-muted mb-8">A summary of your trading on OpenFloat.</p>

    @php
        $groups = [
            'As a seller' => [
                ['Items sold', $stats['sales'], false],
                ['Revenue', Format::credit($stats['revenue']), true],
                ['Average rating', $stats['ratings'] ? number_format($stats['rating'], 1) . ' / 5' : '—', false],
                ['Ratings received', $stats['ratings'], false],
                ['Active listings', $stats['active_listings'], false],
            ],
            'As a buyer' => [
                ['Items bought', $stats['purchases'], false],
                ['Credit spent', Format::credit($stats['spent']), true],
                ['Auctions won', $stats['auctions_won'], false],
                ['Bids placed', $stats['bids'], false],
                ['Auctions joined', $stats['auctions_joined'], false],
            ],
        ];
    @endphp

    @foreach ($groups as $title => $tiles)
        <section class="mb-8">
            <h2 class="mb-4 text-xl font-semibold">{{ $title }}</h2>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                @foreach ($tiles as [$label, $value, $isCredit])
                    <div class="border-border bg-card rounded-xl border p-4">
                        <p class="text-foreground-muted text-sm">{{ $label }}</p>
                        @if ($isCredit)
                            <x-credit class="text-2xl font-semibold" :amount="$value" />
                        @else
                            <p class="text-2xl font-semibold tabular-nums">{{ $value }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
        </section>
    @endforeach

    @if ($stats['auctions_joined'] > 0)
        <p class="text-foreground-muted text-sm">You won {{ $stats['auctions_won'] }} of the
            {{ $stats['auctions_joined'] }} auctions you joined
            ({{ round(($stats['auctions_won'] / $stats['auctions_joined']) * 100) }}%).</p>
    @endif
@endsection
