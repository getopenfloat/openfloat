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
                        <button class="btn btn-ghost btn-sm btn-square" type="button" aria-label="Toggle color theme"
                            data-theme-toggle>
                            <svg class="h-5 w-5 fill-current dark:hidden" aria-hidden="true"
                                xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                                <path
                                    d="M5.64,17l-.71.71a1,1,0,0,0,0,1.41,1,1,0,0,0,1.41,0l.71-.71A1,1,0,0,0,5.64,17ZM5,12a1,1,0,0,0-1-1H3a1,1,0,0,0,0,2H4A1,1,0,0,0,5,12Zm7-7a1,1,0,0,0,1-1V3a1,1,0,0,0-2,0V4A1,1,0,0,0,12,5ZM5.64,7.05a1,1,0,0,0,.7.29,1,1,0,0,0,.71-.29,1,1,0,0,0,0-1.41l-.71-.71A1,1,0,0,0,4.93,6.34Zm12,.29a1,1,0,0,0,.7-.29l.71-.71a1,1,0,1,0-1.41-1.41L17,5.64a1,1,0,0,0,0,1.41A1,1,0,0,0,17.66,7.34ZM21,11H20a1,1,0,0,0,0,2h1a1,1,0,0,0,0-2Zm-9,8a1,1,0,0,0-1,1v1a1,1,0,0,0,2,0V20A1,1,0,0,0,12,19ZM18.36,17A1,1,0,0,0,17,18.36l.71.71a1,1,0,0,0,1.41,0,1,1,0,0,0,0-1.41ZM12,6.5A5.5,5.5,0,1,0,17.5,12,5.51,5.51,0,0,0,12,6.5Zm0,9A3.5,3.5,0,1,1,15.5,12,3.5,3.5,0,0,1,12,15.5Z" />
                            </svg>
                            <svg class="hidden h-5 w-5 fill-current dark:block" aria-hidden="true"
                                xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                                <path
                                    d="M21.64,13a1,1,0,0,0-1.05-.14,8.05,8.05,0,0,1-3.37.73A8.15,8.15,0,0,1,9.08,5.49a8.59,8.59,0,0,1,.25-2A1,1,0,0,0,8,2.36,10.14,10.14,0,1,0,22,14.05,1,1,0,0,0,21.64,13Zm-9.5,6.69A8.14,8.14,0,0,1,7.08,5.22v.27A10.15,10.15,0,0,0,17.22,15.63a9.79,9.79,0,0,0,2.1-.22A8.11,8.11,0,0,1,12.14,19.73Z" />
                            </svg>
                            <span class="md:hidden">Toggle theme</span>
                        </button>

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
                                        <svg class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                            stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"
                                            aria-hidden="true">
                                            <path d="m6 9 6 6 6-6" />
                                        </svg>
                                    </button>
                                    <div class="w-full pt-2 md:absolute md:right-0 md:top-full md:z-50 md:w-48"
                                        id="account-panel" data-dropdown-panel hidden>
                                        <div class="border-border bg-card rounded-lg border p-1 shadow-lg">
                                            <a class="btn btn-ghost btn-sm w-full justify-start"
                                                href="{{ route('profile.show', auth()->user()) }}">My profile</a>
                                            <a class="btn btn-ghost btn-sm w-full justify-start"
                                                href="{{ route('inventory') }}"
                                                @if (request()->routeIs('inventory')) aria-current="page" @endif>Inventory</a>
                                            <a class="btn btn-ghost btn-sm w-full justify-start"
                                                href="{{ route('listings.index') }}"
                                                @if (request()->routeIs('listings.index')) aria-current="page" @endif>Listings</a>
                                            <a class="btn btn-ghost btn-sm w-full justify-start"
                                                href="{{ route('purchases.index') }}"
                                                @if (request()->routeIs('purchases.*')) aria-current="page" @endif>Purchases</a>
                                            <a class="btn btn-ghost btn-sm w-full justify-start"
                                                href="{{ route('inventory.new') }}">New item</a>
                                            <a class="btn btn-ghost btn-sm w-full justify-start"
                                                href="{{ route('following') }}">Following</a>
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
