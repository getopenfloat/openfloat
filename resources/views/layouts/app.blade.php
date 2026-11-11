<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', config('app.name', 'OpenFloat'))</title>

    <script>
        let theme = window.matchMedia('(prefers-color-scheme: dark)').matches ?
            'dark' :
            'light';
        try {
            const savedTheme = localStorage.getItem('openfloat-theme');
            if (savedTheme === 'light' || savedTheme === 'dark') {
                theme = savedTheme;
            }
        } catch {}
        document.documentElement.dataset.theme = theme;
    </script>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="16x16 32x32 48x48">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}" sizes="32x32">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')

    @stack('scripts')
</head>

<body class="flex min-h-screen flex-col bg-base-200 text-base-content">
    <a class="btn btn-neutral absolute -top-20 left-4 z-50 focus:top-4" href="#content">Skip to content</a>

    <header class="border-b border-base-300 bg-base-100">
        <div class="navbar mx-auto max-w-6xl flex-wrap justify-between gap-3 px-6 py-4">
            <div class="flex items-center gap-3">
                <a href="{{ route('landing') }}" aria-label="OpenFloat landing">
                    <img class="brand-logo-light h-8 w-auto" src="{{ asset('images/logo-full.png') }}" alt=""
                        width="384" height="95">
                    <img class="brand-logo-dark h-8 w-auto" src="{{ asset('images/logo-full-dark.svg') }}"
                        alt="" width="384" height="95">
                </a>
                <button class="btn btn-ghost btn-sm" type="button" disabled>Market</button>
            </div>

            <nav class="ml-auto flex flex-wrap items-center gap-2" aria-label="Main">
                {{-- Copied from daisyUI's docs: https://daisyui.com/components/theme-controller/#theme-controller-using-a-swap --}}
                <label class="btn btn-ghost btn-sm btn-square swap swap-rotate">

                    <input type="checkbox" class="theme-controller" value="dark" data-theme-toggle
                        aria-label="Dark mode" />
                    <svg class="swap-off h-5 w-5 fill-current" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"
                        viewBox="0 0 24 24">
                        <path
                            d="M5.64,17l-.71.71a1,1,0,0,0,0,1.41,1,1,0,0,0,1.41,0l.71-.71A1,1,0,0,0,5.64,17ZM5,12a1,1,0,0,0-1-1H3a1,1,0,0,0,0,2H4A1,1,0,0,0,5,12Zm7-7a1,1,0,0,0,1-1V3a1,1,0,0,0-2,0V4A1,1,0,0,0,12,5ZM5.64,7.05a1,1,0,0,0,.7.29,1,1,0,0,0,.71-.29,1,1,0,0,0,0-1.41l-.71-.71A1,1,0,0,0,4.93,6.34Zm12,.29a1,1,0,0,0,.7-.29l.71-.71a1,1,0,1,0-1.41-1.41L17,5.64a1,1,0,0,0,0,1.41A1,1,0,0,0,17.66,7.34ZM21,11H20a1,1,0,0,0,0,2h1a1,1,0,0,0,0-2Zm-9,8a1,1,0,0,0-1,1v1a1,1,0,0,0,2,0V20A1,1,0,0,0,12,19ZM18.36,17A1,1,0,0,0,17,18.36l.71.71a1,1,0,0,0,1.41,0,1,1,0,0,0,0-1.41ZM12,6.5A5.5,5.5,0,1,0,17.5,12,5.51,5.51,0,0,0,12,6.5Zm0,9A3.5,3.5,0,1,1,15.5,12,3.5,3.5,0,0,1,12,15.5Z" />
                    </svg>
                    <svg class="swap-on h-5 w-5 fill-current" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"
                        viewBox="0 0 24 24">
                        <path
                            d="M21.64,13a1,1,0,0,0-1.05-.14,8.05,8.05,0,0,1-3.37.73A8.15,8.15,0,0,1,9.08,5.49a8.59,8.59,0,0,1,.25-2A1,1,0,0,0,8,2.36,10.14,10.14,0,1,0,22,14.05,1,1,0,0,0,21.64,13Zm-9.5,6.69A8.14,8.14,0,0,1,7.08,5.22v.27A10.15,10.15,0,0,0,17.22,15.63a9.79,9.79,0,0,0,2.1-.22A8.11,8.11,0,0,1,12.14,19.73Z" />
                    </svg>
                </label>

                @guest
                    <a class="btn btn-ghost btn-sm" href="{{ route('login') }}"
                        @if (request()->routeIs('login')) aria-current="page" @endif>Sign in</a>
                    <a class="btn btn-primary btn-sm text-neutral" href="{{ route('register') }}"
                        @if (request()->routeIs('register')) aria-current="page" @endif>Register</a>
                @endguest

                @auth
                    {{-- Taken from https://daisyui.com/components/navbar/#navbar-with-icon-indicator-and-dropdown --}}
                    <details class="dropdown dropdown-end">
                        <summary class="btn btn-ghost btn-sm btn-circle" aria-label="Notifications" title="Notifications">
                            <svg aria-hidden="true" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9" />
                                <path d="M10 21h4" />
                            </svg>
                        </summary>
                        <div class="card card-sm dropdown-content bg-base-100 border border-base-300 z-20 mt-3 w-64 shadow">
                            <div class="card-body">
                                <h2 class="font-semibold">Notifications</h2>
                                <p class="text-base-content/60">No notifications to show.</p>
                            </div>
                        </div>
                    </details>

                    <details class="dropdown dropdown-end">
                        <summary class="btn btn-ghost btn-sm btn-circle"
                            aria-label="Account menu for {{ Auth::user()->display_name }}">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor"
                                aria-hidden="true" class="h-8 w-8 text-base-content/70">
                                <path fill-rule="evenodd"
                                    d="M18.685 19.097A9.723 9.723 0 0 0 21.75 12c0-5.385-4.365-9.75-9.75-9.75S2.25 6.615 2.25 12a9.723 9.723 0 0 0 3.065 7.097A9.716 9.716 0 0 0 12 21.75a9.716 9.716 0 0 0 6.685-2.653Zm-12.54-1.285A7.486 7.486 0 0 1 12 15a7.486 7.486 0 0 1 5.855 2.812A8.224 8.224 0 0 1 12 20.25a8.224 8.224 0 0 1-5.855-2.438ZM15.75 9a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0Z"
                                    clip-rule="evenodd" />
                            </svg>
                        </summary>
                        <ul
                            class="menu menu-sm dropdown-content bg-base-100 border border-base-300 rounded-box z-20 mt-3 w-52 p-2 shadow">
                            <li class="menu-title truncate">{{ Auth::user()->display_name }}</li>
                            <li><button type="button" disabled>Profile</button></li>
                            <li><button type="submit" form="logout-form">Logout</button></li>
                        </ul>
                        <form id="logout-form" method="POST" action="{{ route('logout') }}">
                            @csrf
                        </form>
                    </details>
                @endauth

            </nav>
        </div>
    </header>

    <main id="content" class="mx-auto w-full max-w-6xl flex-1 px-6 py-12 sm:py-16">
        @if (session('success'))
            <p class="alert alert-success mb-8" role="status">{{ session('success') }}</p>
        @endif

        @yield('content')
    </main>

    <footer class="border-t border-base-300 bg-base-100 py-6 text-sm">
        <div class="mx-auto max-w-6xl px-6">
            OpenFloat, LBAW 2026/27, Group 2621.
        </div>
    </footer>
</body>

</html>
