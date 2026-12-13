{{--
    Site header: logo + links. Below lg the links collapse behind a hamburger
    (styles: .navbar-menu in app.css, toggling: resources/js/navbar.js).
    Props: links (route name => label), home (route the logo goes to).
--}}
@props(['links' => [], 'home' => 'landing'])

@php
    // Who is logged in decides the account buttons (the auth:admin middleware makes "admin" the default guard).
    $isAdmin = auth()->getDefaultDriver() === 'admin';

    // The account menu: [label, url, pages that light it up], with a divider between the groups.
    $menu = [];
    if (auth()->check() && !$isAdmin) {
        $menu = [
            [
                ['My area', route('account.overview'), ['me']],
                ['My inventory', route('inventory'), ['me/inventory*', 'me/listings*', 'me/listing-drafts*']],
                ['My trades', route('account.trades', 'purchases'), ['me/trades*']],
                ['My watchlist', route('following'), ['me/watchlist']],
                ['My price alerts', route('price-alerts.index'), ['me/price-alerts*']],
            ],
            [
                ['My profile', route('profile.show', auth()->user()), ['profile/' . auth()->id()]],
                ['Account settings', route('profile.edit'), ['me/profile', 'me/notifications', 'me/credit']],
            ],
        ];
    }
@endphp

<header class="border-border bg-card border-b">
    <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-x-3 px-6 py-4">
        <a href="{{ route($home) }}" aria-label="OpenFloat home">
            <img class="h-8 w-auto dark:hidden" src="{{ asset('images/logo-full.png') }}" alt="" width="384"
                height="95">
            <img class="hidden h-8 w-auto dark:block" src="{{ asset('images/logo-full-dark.svg') }}" alt=""
                width="384" height="95">
        </a>

        <button class="group/toggle btn btn-ghost btn-sm btn-square ml-auto lg:hidden" type="button"
            aria-expanded="false" aria-controls="navbar-menu" aria-label="Open menu" data-navbar-toggle>
            <x-icons.menu class="h-5 w-5 group-aria-expanded/toggle:hidden" />
            <x-icons.close class="hidden h-5 w-5 group-aria-expanded/toggle:block" />
        </button>

        <div id="navbar-menu" class="navbar-menu lg:flex lg:flex-1" data-navbar-menu>
            <div class="min-h-0 max-lg:overflow-hidden lg:flex lg:flex-1">
                <div
                    class="max-lg:border-border flex gap-3 max-lg:mt-4 max-lg:flex-col max-lg:border-t max-lg:pt-3 lg:flex-1 lg:items-center">
                    <nav class="flex gap-1 max-lg:flex-col" aria-label="Main">
                        @foreach ($links as $route => $label)
                            {{-- Lit on its page and anything under it, so My area covers all of /me. Styled by .nav-link[aria-current='page']. --}}
                            @php $path = ltrim(route($route, absolute: false), '/'); @endphp
                            <a class="nav-link" href="{{ route($route) }}"
                                @if (request()->is($path, "$path/*")) aria-current="page" @endif>{{ $label }}</a>
                        @endforeach
                    </nav>

                    <nav class="flex gap-2 max-lg:flex-col lg:ml-auto lg:items-center" aria-label="Account">
                        @if (!auth()->check() || $isAdmin)
                            <x-theme-toggle />
                        @endif

                        @guest
                            <a class="btn btn-ghost btn-sm" href="{{ route('login') }}"
                                @if (request()->routeIs('login')) aria-current="page" @endif>Sign in</a>
                            <a class="btn btn-primary btn-sm" href="{{ route('register') }}"
                                @if (request()->routeIs('register')) aria-current="page" @endif>Register</a>
                        @endguest

                        @auth
                            @if ($isAdmin)
                                <form method="POST" action="{{ route('admin.logout') }}">
                                    @csrf
                                    <button class="btn btn-ghost btn-sm" type="submit">Logout</button>
                                </form>
                            @else
                                @php($credit = auth()->user()->credit())
                                <div class="group relative">
                                    <button class="btn btn-ghost btn-sm gap-1.5 tabular-nums" type="button">
                                        <x-credit class="font-semibold" :amount="$credit['available']" />
                                        @if ($credit['reserved'] > 0)
                                            <span
                                                class="text-foreground-muted text-xs max-sm:hidden">+{{ $credit['reserved'] }}</span>
                                        @endif
                                    </button>
                                    <div
                                        class="absolute right-0 top-full z-50 hidden w-72 pt-2 group-focus-within:block group-hover:block">
                                        <div
                                            class="border-border bg-card divide-border divide-y rounded-lg border text-sm shadow-lg">
                                            <div class="flex flex-col gap-2 p-4">
                                                <div class="flex items-baseline justify-between">
                                                    <span class="text-foreground-muted">Total balance</span>
                                                    <x-credit class="font-semibold" :amount="$credit['total']" />
                                                </div>
                                                <div class="bg-background flex h-1.5 gap-0.5 overflow-hidden rounded-full">
                                                    <span class="bg-primary"
                                                        style="width: {{ $credit['available_share'] }}%"></span>
                                                    <span class="flex-1 bg-amber-500"></span>
                                                </div>
                                            </div>
                                            <div class="flex items-center justify-between gap-4 p-4">
                                                <div>
                                                    <p class="flex items-center gap-2 font-semibold"><span
                                                            class="bg-primary size-2 rounded-full"></span>Available</p>
                                                    <p class="text-foreground-muted pl-4 text-xs">Use it to bid and buy.
                                                    </p>
                                                </div>
                                                <x-credit class="font-semibold" :amount="$credit['available']" />
                                            </div>
                                            <div class="p-4">
                                                <div class="flex items-center justify-between gap-4">
                                                    <div>
                                                        <p class="flex items-center gap-2 font-semibold"><span
                                                                class="size-2 rounded-full bg-amber-500"></span>On hold
                                                        </p>
                                                        <p class="text-foreground-muted pl-4 text-xs">Returned if you
                                                            are
                                                            outbid.</p>
                                                    </div>
                                                    <x-credit class="font-semibold" :amount="$credit['reserved']" />
                                                </div>
                                                @if ($credit['holds']->isNotEmpty())
                                                    <ul
                                                        class="text-foreground-muted mt-3 flex flex-col gap-1.5 pl-4 text-xs">
                                                        @foreach ($credit['holds'] as $hold)
                                                            <li class="flex items-center justify-between gap-3">
                                                                <a class="truncate hover:underline"
                                                                    href="{{ route('listings.show', $hold->listing_id) }}">{{ $hold->name }}</a>
                                                                <x-credit class="shrink-0" :amount="$hold->amount" />
                                                            </li>
                                                        @endforeach
                                                    </ul>
                                                @endif
                                            </div>
                                            <a class="text-primary block p-3 text-center font-medium hover:underline"
                                                href="{{ route('account.credit') }}">Top up and history</a>
                                        </div>
                                    </div>
                                </div>
                                <x-notifications-popover />
                                <div class="relative" data-dropdown>
                                    <button class="btn btn-ghost btn-sm" type="button" data-dropdown-trigger
                                        aria-label="Account menu" aria-expanded="false" aria-controls="account-panel">
                                        <x-avatar class="size-7 text-sm" :user="auth()->user()" />
                                        <span class="lg:hidden">Account</span>
                                        <x-icons.chevron class="size-3" stroke-width="1.75" />
                                    </button>
                                    <div class="w-full pt-2 lg:absolute lg:right-0 lg:top-full lg:z-50 lg:w-48"
                                        id="account-panel" data-dropdown-panel hidden>
                                        <div class="border-border bg-card rounded-lg border p-1 shadow-lg">
                                            @foreach ($menu as $group)
                                                @if (!$loop->first)
                                                    <div class="border-border my-1 border-t"></div>
                                                @endif
                                                @foreach ($group as [$label, $url, $pages])
                                                    <a class="btn btn-ghost btn-sm w-full justify-start"
                                                        href="{{ $url }}"
                                                        @if (request()->is(...$pages)) aria-current="page" @endif>{{ $label }}</a>
                                                @endforeach
                                            @endforeach
                                            <x-theme-toggle menu />
                                            <form class="border-border mt-1 border-t pt-1" method="POST"
                                                action="{{ route('logout') }}">
                                                @csrf
                                                <button class="btn btn-ghost btn-sm w-full justify-start"
                                                    type="submit">Logout</button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        @endauth
                    </nav>
                </div>
            </div>
        </div>
    </div>
</header>
