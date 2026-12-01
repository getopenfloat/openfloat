{{--
    Site header: logo + links. Below md the links collapse behind a hamburger
    (styles: .navbar-menu in app.css, toggling: resources/js/navbar.js).
    Props: links (route name => label), home (route the logo goes to).
--}}
@use('Illuminate\Support\Str')

@props(['links' => [], 'home' => 'landing'])

@php
    // Who is logged in decides the account buttons (the auth:admin middleware makes "admin" the default guard).
    $isAdmin = auth()->getDefaultDriver() === 'admin';
@endphp

<header class="border-border bg-card border-b">
    <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-x-3 px-6 py-4">
        <a href="{{ route($home) }}" aria-label="OpenFloat home">
            <img class="h-8 w-auto dark:hidden" src="{{ asset('images/logo-full.png') }}" alt="" width="384"
                height="95">
            <img class="hidden h-8 w-auto dark:block" src="{{ asset('images/logo-full-dark.svg') }}" alt=""
                width="384" height="95">
        </a>

        <button class="group/toggle btn btn-ghost btn-sm btn-square ml-auto md:hidden" type="button"
            aria-expanded="false" aria-controls="navbar-menu" aria-label="Open menu" data-navbar-toggle>
            <svg class="h-5 w-5 group-aria-expanded/toggle:hidden" viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                <path d="M4 6h16M4 12h16M4 18h16" />
            </svg>
            <svg class="hidden h-5 w-5 group-aria-expanded/toggle:block" viewBox="0 0 24 24" fill="none"
                stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                <path d="M6 6l12 12M18 6 6 18" />
            </svg>
        </button>

        <div id="navbar-menu" class="navbar-menu md:flex md:flex-1" data-navbar-menu>
            <div class="min-h-0 max-md:overflow-hidden md:flex md:flex-1">
                <div
                    class="max-md:border-border flex gap-3 max-md:mt-4 max-md:flex-col max-md:border-t max-md:pt-3 md:flex-1 md:items-center">
                    <nav class="flex gap-1 max-md:flex-col" aria-label="Main">
                        @foreach ($links as $route => $label)
                            {{-- The highlight comes from .btn-ghost[aria-current='page'] in app.css. --}}
                            <a class="btn btn-ghost btn-sm" href="{{ route($route) }}"
                                @if (request()->routeIs($route)) aria-current="page" @endif>{{ $label }}</a>
                        @endforeach
                    </nav>

                    <nav class="flex gap-2 max-md:flex-col md:ml-auto md:items-center" aria-label="Account">
                        @if (!auth()->check() || $isAdmin)
                            <x-theme-toggle />
                        @endif

                        @guest
                            <a class="btn btn-ghost btn-sm" href="{{ route('login') }}"
                                @if (request()->routeIs('login')) aria-current="page" @endif>Sign in</a>
                            <a class="btn btn-primary btn-sm text-primary-foreground" href="{{ route('register') }}"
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
                                    <div class="absolute right-0 top-full z-50 hidden w-72 pt-2 group-hover:block">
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
                                        @if (auth()->user()->hasProfilePicture())
                                            <img class="block size-7 shrink-0 rounded-full object-cover"
                                                src="{{ auth()->user()->picture }}" alt="" width="28"
                                                height="28">
                                        @else
                                            <span
                                                class="bg-primary/15 text-primary flex size-7 shrink-0 items-center justify-center rounded-full text-sm font-semibold"
                                                aria-hidden="true">
                                                {{ Str::upper(Str::substr(auth()->user()->display_name, 0, 1)) }}
                                            </span>
                                        @endif
                                        <span class="md:hidden">Account</span>
                                        <x-chevron class="size-3" stroke-width="1.75" />
                                    </button>
                                    <div class="w-full pt-2 md:absolute md:right-0 md:top-full md:z-50 md:w-48"
                                        id="account-panel" data-dropdown-panel hidden>
                                        <div class="border-border bg-card rounded-lg border p-1 shadow-lg">
                                            <a class="btn btn-ghost btn-sm w-full justify-start"
                                                href="{{ route('profile.show', auth()->user()) }}"
                                                @if (request()->routeIs('profile.show') && auth()->user()->is(request()->route('user'))) aria-current="page" @endif>My
                                                profile</a>
                                            <a class="btn btn-ghost btn-sm w-full justify-start"
                                                href="{{ route('profile.edit') }}"
                                                @if (request()->routeIs('profile.edit')) aria-current="page" @endif>Settings</a>
                                            <a class="btn btn-ghost btn-sm w-full justify-start"
                                                href="{{ route('inventory') }}"
                                                @if (request()->routeIs('inventory')) aria-current="page" @endif>Inventory</a>
                                            <a class="btn btn-ghost btn-sm w-full justify-start"
                                                href="{{ route('listings.index') }}"
                                                @if (request()->routeIs('listings.index')) aria-current="page" @endif>Listings</a>
                                            <a class="btn btn-ghost btn-sm w-full justify-start"
                                                href="{{ route('account.trades', 'bought') }}"
                                                @if (request()->routeIs('account.trades', 'purchases.*')) aria-current="page" @endif>Trades</a>
                                            <a class="btn btn-ghost btn-sm w-full justify-start"
                                                href="{{ route('account.bids') }}"
                                                @if (request()->routeIs('account.bids')) aria-current="page" @endif>My bids</a>
                                            <a class="btn btn-ghost btn-sm w-full justify-start"
                                                href="{{ route('following') }}"
                                                @if (request()->routeIs('following')) aria-current="page" @endif>Following</a>
                                            <a class="btn btn-ghost btn-sm w-full justify-start"
                                                href="{{ route('account.credit') }}"
                                                @if (request()->routeIs('account.credit')) aria-current="page" @endif>Credit</a>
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
