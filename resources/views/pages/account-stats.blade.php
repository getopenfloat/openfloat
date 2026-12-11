@use('App\Support\Format')
@use('Illuminate\Support\Str')

@extends('layouts.app')

@section('title', 'Statistics | OpenFloat')

@section('content')
    @php
        // [label, value, note, 'credit' or 'rating' or null for a plain number]
        $halves = [
            'As a seller' => [
                ['Items sold', $seller['sold'], null, null],
                ['Credit earned', $seller['earned'], null, 'credit'],
                [
                    'Average rating',
                    $seller['ratings'] ? number_format($seller['rating'], 1) : null,
                    $seller['ratings'] . ' ' . Str::plural('rating', $seller['ratings']),
                    'rating',
                ],
                ['Active listings', $seller['active_listings'], null, null],
            ],
            'As a buyer' => [
                ['Items bought', $buyer['bought'], null, null],
                ['Credit spent', $buyer['spent'], null, 'credit'],
                [
                    'Auctions won',
                    $buyer['auctions_won'],
                    $buyer['auctions_joined']
                        ? 'of ' .
                            $buyer['auctions_joined'] .
                            ' joined (' .
                            Format::percentage(($buyer['auctions_won'] / $buyer['auctions_joined']) * 100) .
                            ')'
                        : null,
                    null,
                ],
                ['Bids placed', $buyer['bids'], null, null],
            ],
        ];
    @endphp

    @include('partials.trades-tabs')

    @foreach ($halves as $title => $tiles)
        <section class="mb-8">
            <h2 class="mb-3 text-lg font-semibold">{{ $title }}</h2>
            <dl class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                @foreach ($tiles as [$label, $value, $note, $type])
                    <div class="border-border bg-card rounded-xl border p-4">
                        <dt class="text-foreground-muted text-sm">{{ $label }}</dt>
                        <dd class="mt-1 flex items-center gap-1.5 text-2xl font-bold tabular-nums">
                            @if ($type === 'credit')
                                <x-credit :amount="$value" />
                            @elseif ($type === 'rating')
                                <x-icons.star class="size-5" />{{ $value ?? '-' }}
                            @else
                                {{ $value }}
                            @endif
                        </dd>
                        @if ($note)
                            <dd class="text-foreground-muted text-sm">{{ $note }}</dd>
                        @endif
                    </div>
                @endforeach
            </dl>
        </section>
    @endforeach
@endsection
