@extends('layouts.app')

@section('title', 'Statistics | OpenFloat')

@section('content')
    @php
        // [label, value, is it an amount of credit?]
        $halves = [
            'As a seller' => [
                ['Items sold', $seller['sold'], false],
                ['Credit earned', $seller['earned'], true],
                [
                    'Average rating',
                    $seller['ratings'] ? number_format($seller['rating'], 1) . ' / 5' : 'No ratings yet',
                    false,
                ],
                ['Ratings received', $seller['ratings'], false],
                ['Active listings', $seller['active_listings'], false],
            ],
            'As a buyer' => [
                ['Items bought', $buyer['bought'], false],
                ['Credit spent', $buyer['spent'], true],
                ['Auctions won', $buyer['auctions_won'], false],
                ['Bids placed', $buyer['bids'], false],
                [
                    'Auctions won / joined',
                    $buyer['auctions_joined']
                        ? $buyer['auctions_won'] .
                            ' / ' .
                            $buyer['auctions_joined'] .
                            ' (' .
                            round(($buyer['auctions_won'] / $buyer['auctions_joined']) * 100) .
                            '%)'
                        : 'No auctions yet',
                    false,
                ],
            ],
        ];
    @endphp

    @include('partials.trades-tabs')

    <p class="text-foreground-muted mb-8">A summary of your trading on OpenFloat.</p>

    {{-- Two halves side by side on wide screens, one under the other on phones. --}}
    <div class="grid gap-8 lg:grid-cols-2">
        @foreach ($halves as $title => $tiles)
            <section class="border-border bg-card/50 rounded-2xl border p-6">
                <h2 class="mb-4 text-xl font-semibold">{{ $title }}</h2>
                <div class="grid gap-4 sm:grid-cols-2">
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
    </div>
@endsection
