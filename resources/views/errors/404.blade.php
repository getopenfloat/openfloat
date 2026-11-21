@php
    // Admin 404s (e.g. /admin/users) keep the admin layout and link back into the admin area.
    $isAdmin = request()->is('admin/*') && auth('admin')->check();
    $home = route($isAdmin ? 'admin.home' : 'landing');

    // "Go back" returns to the page that linked here; without one (URL typed directly), it goes home.
    $back = request()->headers->get('referer', $home);
@endphp

@extends($isAdmin ? 'layouts.admin' : 'layouts.app')

@section('title', 'Page not found | OpenFloat')

@section('content')
    <section class="mx-auto flex max-w-2xl flex-col items-center text-center">
        <img class="mb-6 w-full max-w-xl dark:hidden" src="{{ asset('images/404/light.webp') }}" alt="404" width="1152"
            height="768">
        <img class="mb-6 hidden w-full max-w-xl dark:block" src="{{ asset('images/404/dark.webp') }}" alt="404"
            width="1152" height="768">

        <h1 class="text-3xl font-bold sm:text-4xl">This page is in camouflage 🫣</h1>
        <p class="text-foreground-muted mt-4 max-w-md">
            We couldn't find the page you're looking for. Let's get you back to shopping for some skins.
        </p>

        <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
            <a class="btn btn-primary" href="{{ $back }}">Go back</a>
            @if ($isAdmin)
                <a class="btn btn-secondary" href="{{ $home }}">Admin home</a>
            @else
                <a class="btn btn-secondary" href="{{ route('market') }}">Explore the market</a>
            @endif
        </div>
    </section>
@endsection
