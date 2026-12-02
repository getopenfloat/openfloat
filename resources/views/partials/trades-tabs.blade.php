{{--
    Heading and bar shared by the four Trades tabs. Each tab is a normal link to its own GET route
    (no AJAX), and the current one is marked with aria-current, the same highlight as the navbar.
--}}
@php
    $tabs = [
        [
            'Purchases',
            route('account.trades', 'purchases'),
            request()->routeIs('account.trades') && request()->route('side') === 'purchases',
        ],
        [
            'Sales',
            route('account.trades', 'sales'),
            request()->routeIs('account.trades') && request()->route('side') === 'sales',
        ],
        ['My bids', route('account.bids'), request()->routeIs('account.bids')],
        ['Statistics', route('account.stats'), request()->routeIs('account.stats')],
    ];
@endphp

<h1 class="mb-3 text-3xl font-bold">Trades</h1>

<nav class="border-border mb-6 flex gap-2 overflow-x-auto border-b pb-3" aria-label="Trades">
    @foreach ($tabs as [$label, $url, $current])
        <a class="btn btn-ghost shrink-0 px-5 py-2.5 text-base sm:px-6 sm:py-3 sm:text-lg" href="{{ $url }}"
            @if ($current) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>
