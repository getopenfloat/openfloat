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
        <x-navbar :links="['market' => 'Market']" />
    @show

    <main id="content" class="mx-auto w-full max-w-6xl flex-1 px-6 py-12 sm:py-16">
        @if (session('success'))
            <x-alert type="success" class="mb-8">{{ session('success') }}</x-alert>
        @endif

        @yield('content')
    </main>

    @section('footer')
        <footer class="border-border bg-card border-t py-6 text-sm">
            <div class="mx-auto max-w-6xl px-6">
                OpenFloat, LBAW 2026/27, Group 2621.
            </div>
        </footer>
    @show
</body>

</html>
