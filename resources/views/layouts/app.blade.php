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

<body class="bg-background text-foreground flex min-h-screen flex-col">
    @php
        $isAdminPage = request()->routeIs('admin.*') && auth('admin')->check();
    @endphp
    <a class="btn btn-primary absolute -top-20 left-4 z-50 focus:top-4" href="#content">Skip to content</a>

    <header class="border-border bg-card border-b">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-3 px-6 py-4">
            <div class="flex items-center gap-3">
                <a href="{{ route($isAdminPage ? 'admin.home' : 'landing') }}"
                    aria-label="{{ $isAdminPage ? 'OpenFloat administration home' : 'OpenFloat landing' }}">
                    <img class="h-8 w-auto dark:hidden" src="{{ asset('images/logo-full.png') }}" alt=""
                        width="384" height="95">
                    <img class="hidden h-8 w-auto dark:block" src="{{ asset('images/logo-full-dark.svg') }}"
                        alt="" width="384" height="95">
                </a>
                @unless ($isAdminPage)
                    <a class="btn btn-ghost btn-sm" href="{{ route('market') }}"
                        @if (request()->routeIs('market')) aria-current="page" @endif>Market</a>
                @endunless
            </div>

            @if ($isAdminPage)
                <nav class="flex flex-wrap items-center gap-1" aria-label="Administration">
                    @foreach (['home' => 'Home', 'users' => 'Users', 'listings' => 'Listings', 'reports' => 'Reports'] as $page => $label)
                        @if (Route::has('admin.' . $page))
                            <a @class([
                                'btn btn-ghost btn-sm',
                                'bg-background' => request()->routeIs('admin.' . $page),
                            ]) href="{{ route('admin.' . $page) }}"
                                @if (request()->routeIs('admin.' . $page)) aria-current="page" @endif>{{ $label }}</a>
                        @else
                            <span class="px-3 py-1.5 text-sm font-semibold opacity-50"
                                aria-disabled="true">{{ $label }}</span>
                        @endif
                    @endforeach
                </nav>
            @endif

            <nav class="ml-auto flex items-center gap-2" aria-label="Account">
                {{-- Icons from https://daisyui.com/components/theme-controller/ --}}
                <button class="btn btn-ghost btn-sm btn-square" type="button" data-theme-toggle>
                    <svg class="h-5 w-5 fill-current dark:hidden" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"
                        viewBox="0 0 24 24">
                        <path
                            d="M5.64,17l-.71.71a1,1,0,0,0,0,1.41,1,1,0,0,0,1.41,0l.71-.71A1,1,0,0,0,5.64,17ZM5,12a1,1,0,0,0-1-1H3a1,1,0,0,0,0,2H4A1,1,0,0,0,5,12Zm7-7a1,1,0,0,0,1-1V3a1,1,0,0,0-2,0V4A1,1,0,0,0,12,5ZM5.64,7.05a1,1,0,0,0,.7.29,1,1,0,0,0,.71-.29,1,1,0,0,0,0-1.41l-.71-.71A1,1,0,0,0,4.93,6.34Zm12,.29a1,1,0,0,0,.7-.29l.71-.71a1,1,0,1,0-1.41-1.41L17,5.64a1,1,0,0,0,0,1.41A1,1,0,0,0,17.66,7.34ZM21,11H20a1,1,0,0,0,0,2h1a1,1,0,0,0,0-2Zm-9,8a1,1,0,0,0-1,1v1a1,1,0,0,0,2,0V20A1,1,0,0,0,12,19ZM18.36,17A1,1,0,0,0,17,18.36l.71.71a1,1,0,0,0,1.41,0,1,1,0,0,0,0-1.41ZM12,6.5A5.5,5.5,0,1,0,17.5,12,5.51,5.51,0,0,0,12,6.5Zm0,9A3.5,3.5,0,1,1,15.5,12,3.5,3.5,0,0,1,12,15.5Z" />
                    </svg>
                    <svg class="hidden h-5 w-5 fill-current dark:block" aria-hidden="true"
                        xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">
                        <path
                            d="M21.64,13a1,1,0,0,0-1.05-.14,8.05,8.05,0,0,1-3.37.73A8.15,8.15,0,0,1,9.08,5.49a8.59,8.59,0,0,1,.25-2A1,1,0,0,0,8,2.36,10.14,10.14,0,1,0,22,14.05,1,1,0,0,0,21.64,13Zm-9.5,6.69A8.14,8.14,0,0,1,7.08,5.22v.27A10.15,10.15,0,0,0,17.22,15.63a9.79,9.79,0,0,0,2.1-.22A8.11,8.11,0,0,1,12.14,19.73Z" />
                    </svg>
                </button>

                @guest
                    <a class="btn btn-ghost btn-sm" href="{{ route('login') }}"
                        @if (request()->routeIs('login')) aria-current="page" @endif>Sign in</a>
                    <a class="btn btn-primary btn-sm text-primary-foreground" href="{{ route('register') }}"
                        @if (request()->routeIs('register')) aria-current="page" @endif>Register</a>
                @endguest

                @auth
                    @unless ($isAdminPage)
                        <button class="btn btn-ghost btn-sm btn-square" type="button" aria-label="Notifications">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"
                                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9" />
                                <path d="M10 21h4" />
                            </svg>
                        </button>
                    @endunless
                    <form method="POST"
                        action="{{ route(auth()->getDefaultDriver() === 'admin' ? 'admin.logout' : 'logout') }}">
                        @csrf
                        <button class="btn btn-ghost btn-sm" type="submit">Logout</button>
                    </form>
                @endauth

            </nav>
        </div>
    </header>

    <main id="content" class="mx-auto w-full max-w-6xl flex-1 px-6 py-12 sm:py-16">
        @if (session('success'))
            <x-alert type="success" class="mb-8">{{ session('success') }}</x-alert>
        @endif

        @yield('content')
    </main>

    <footer class="border-border bg-card border-t py-6 text-sm">
        <div class="mx-auto max-w-6xl px-6">
            OpenFloat, LBAW 2026/27, Group 2621.
        </div>
    </footer>
</body>

</html>
