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
    <a class="btn btn-primary absolute -top-20 left-4 z-50 focus:top-4" href="#content">Skip to content</a>

    {{-- Layouts that extend this one (e.g. layouts/admin) can replace the navbar and footer. --}}
    @section('navbar')
        <x-navbar :links="['market' => 'Market', 'skin-guide' => 'Skin guide']" />
    @show

    <main id="content" class="mx-auto w-full max-w-6xl flex-1 px-6 py-6 sm:py-8">
        @if (session('success'))
            <x-alert type="success" class="mb-8">{{ session('success') }}</x-alert>
        @endif

        @yield('content')
    </main>

    <x-confirm-dialog id="form-confirm" title="Are you sure?" />

    @section('footer')
        <footer class="border-border bg-card border-t text-sm">
            <div class="mx-auto grid max-w-6xl gap-10 px-6 py-12 sm:grid-cols-2 lg:grid-cols-[2fr_1fr_1fr]">
                <div class="sm:col-span-2 lg:col-span-1">
                    <a class="inline-block" href="{{ route('landing') }}">
                        <img class="h-8 w-auto dark:hidden" src="{{ asset('images/logo-full.png') }}" alt="OpenFloat logo"
                            width="384" height="95">
                        <img class="hidden h-8 w-auto dark:block" src="{{ asset('images/logo-full-dark.svg') }}"
                            alt="OpenFloat logo dark" width="384" height="95">
                    </a>
                    <p class="text-foreground-muted mt-4 max-w-xs">Buy, sell and auction Counter-Strike 2
                        items.</p>
                    <p class="text-foreground-muted/70 mt-4 text-xs">LBAW 2026/27 · Group 2621</p>
                </div>

                <nav>
                    <h2 class="font-semibold">Explore</h2>
                    <ul class="text-foreground-muted mt-4 space-y-3">
                        <li><a class="hover:text-foreground hover:underline" href="{{ route('landing') }}">Home</a></li>
                        <li><a class="hover:text-foreground hover:underline" href="{{ route('market') }}">Market</a></li>
                        <li><a class="hover:text-foreground hover:underline" href="{{ route('skin-guide') }}">Skin
                                guide</a></li>
                    </ul>
                </nav>

                <nav>
                    <h2 class="font-semibold">Project</h2>
                    <ul class="text-foreground-muted mt-4 space-y-3">
                        <li><a class="hover:text-foreground hover:underline"
                                href="https://github.com/getopenfloat/openfloat">Source code</a></li>
                        <li><a class="hover:text-foreground hover:underline" href="{{ route('about') }}">About</a></li>
                        <li><a class="hover:text-foreground hover:underline" href="{{ route('contact') }}">Contact</a></li>
                        <li><a class="hover:text-foreground hover:underline"
                                href="https://gitlab.up.pt/lbaw/lbaw2627/lbaw2621/-/wikis/home">Project wiki</a></li>
                    </ul>
                </nav>
            </div>
        </footer>
    @show
</body>

</html>
