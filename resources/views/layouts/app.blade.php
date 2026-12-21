<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', config('app.name', 'OpenFloat'))</title>

    @php
        $ogTitle =
            trim($__env->yieldContent('og_title')) ?:
            trim($__env->yieldContent('title', config('app.name', 'OpenFloat')));
        $ogDescription =
            trim($__env->yieldContent('og_description')) ?:
            'Buy, sell and auction Counter-Strike 2 items on OpenFloat, an open-source marketplace.';
        $ogImage = trim($__env->yieldContent('og_image'));
        $ogImageAlt = trim($__env->yieldContent('og_image_alt')) ?: ($ogImage ? $ogTitle : 'OpenFloat logo');
    @endphp
    <meta name="description" content="{{ $ogDescription }}">
    <meta property="og:site_name" content="{{ config('app.name', 'OpenFloat') }}">
    <meta property="og:type" content="{{ $__env->yieldContent('og_type', 'website') }}">
    <meta property="og:title" content="{{ $ogTitle }}">
    <meta property="og:description" content="{{ $ogDescription }}">
    <meta property="og:url" content="{{ url()->current() }}">
    @if ($ogImage)
        <meta property="og:image" content="{{ url($ogImage) }}">
    @else
        <meta property="og:image" content="{{ asset('images/logo-full.png') }}">
        <meta property="og:image:width" content="384">
        <meta property="og:image:height" content="95">
    @endif
    <meta property="og:image:alt" content="{{ $ogImageAlt }}">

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
        <x-navbar :links="auth()->check()
            ? ['market' => 'Market', 'account.overview' => 'My area']
            : ['market' => 'Market', 'skin-guide' => 'Skin guide']" />
    @show

    @section('main')
        <main id="content" tabindex="-1" class="mx-auto w-full max-w-6xl flex-1 px-6 py-6 sm:py-8">
            @if (auth()->getDefaultDriver() !== 'admin' && auth()->user()?->state === \App\Enums\AccountState::Blocked)
                <x-alert type="warning" class="mb-8">Your account is blocked. You can still browse the market and view
                    your
                    history, but trading, creating items or alerts, and editing your profile are disabled.</x-alert>
            @endif

            @foreach (['success', 'warning', 'info'] as $flash)
                @if (session($flash))
                    <x-alert :type="$flash" class="mb-8">{{ session($flash) }}</x-alert>
                @endif
            @endforeach

            @yield('content')
        </main>
    @show

    <x-confirm-dialog id="form-confirm" title="Are you sure?" />

    @section('footer')
        <footer class="border-border bg-card border-t text-sm">
            <div class="mx-auto grid max-w-6xl gap-10 px-6 py-12 sm:grid-cols-2 lg:grid-cols-[2fr_1fr_1fr]">
                <div class="sm:col-span-2 lg:col-span-1">
                    <a class="inline-block" href="{{ route('landing') }}" aria-label="OpenFloat home">
                        <x-logo />
                    </a>
                    <p class="text-foreground-muted mt-4 max-w-xs">Buy, sell and auction Counter-Strike 2
                        items.</p>
                    <p class="text-foreground-muted mt-4 text-xs">LBAW 2026/27 · Group 2621</p>
                </div>

                @php
                    $footer = [
                        'Explore' => [
                            'Home' => route('landing'),
                            'Market' => route('market'),
                            'Skin guide' => route('skin-guide'),
                        ],
                        'Project' => [
                            'Source code' => 'https://github.com/getopenfloat/openfloat',
                            'About' => route('about'),
                            'Contact' => route('contact'),
                            'Project wiki' => 'https://gitlab.up.pt/lbaw/lbaw2627/lbaw2621/-/wikis/home',
                        ],
                    ];
                @endphp
                @foreach ($footer as $heading => $links)
                    <nav aria-label="{{ $heading }}">
                        <h2 class="font-semibold">{{ $heading }}</h2>
                        <ul class="text-foreground-muted mt-4 space-y-3">
                            @foreach ($links as $label => $url)
                                <li><a class="hover:text-foreground hover:underline"
                                        href="{{ $url }}">{{ $label }}</a></li>
                            @endforeach
                        </ul>
                    </nav>
                @endforeach
            </div>
        </footer>
    @show
    @auth
        <div role="status" data-notification-status hidden
            class="border-border bg-card pointer-events-none fixed bottom-2 right-3 z-50 max-w-xs rounded-lg border px-4 py-3 text-sm shadow-lg">
        </div>
    @endauth
</body>

</html>
