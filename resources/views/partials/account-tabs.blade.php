{{--
    Tab bar shared by every account hub page. Each tab is a normal link to its own GET route,
    so the hub works without JavaScript and every tab has its own URL.
--}}
@php
    $tabs = [
        'account.bids' => 'My bids',
        'account.sales' => 'Sales',
        'purchases.index' => 'Purchases',
        'account.credit' => 'Credit',
        'account.stats' => 'Statistics',
        'account.password' => 'Password',
    ];
@endphp

<nav class="border-border mb-8 flex gap-1 overflow-x-auto border-b pb-2" aria-label="Account">
    @foreach ($tabs as $route => $label)
        {{-- Same highlight as the navbar: .btn-ghost[aria-current='page'] --}}
        <a class="btn btn-ghost btn-sm shrink-0" href="{{ route($route) }}"
            @if (request()->routeIs($route)) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>
