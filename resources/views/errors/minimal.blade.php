@php
    // Admin errors (e.g. /admin/users) keep the admin layout and link back into the admin area.
    // The auth check is rescued so a 500 caused by the database still renders.
    $isAdmin = request()->is('admin/*') && rescue(fn () => auth('admin')->check(), false, false);
    $home = route($isAdmin ? 'admin.home' : 'landing');

    // "Go back" returns to the page that linked here; without one (URL typed directly), it goes home.
    $back = request()->headers->get('referer', $home);
@endphp

@extends($isAdmin ? 'layouts.admin' : 'layouts.app')

@section('title')
    @yield('message') | OpenFloat
@endsection

@section('content')
    <section class="mx-auto flex max-w-2xl flex-col items-center text-center">
        @hasSection('image')
            @yield('image')
        @else
            <img class="mb-6 w-full max-w-md" src="{{ asset('images/errors/confused-chameleon.webp') }}"
                alt="A confused chameleon hesitantly raising a front foot" width="1774" height="887">
        @endif

        <h1 class="text-3xl font-bold sm:text-4xl">@yield('message')</h1>
        <p class="text-foreground-muted mt-4 max-w-md">@yield('description')</p>

        <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
            @hasSection('action-url')
                <a class="btn btn-primary" href="@yield('action-url')">@yield('action-label')</a>
            @else
                <a class="btn btn-primary" href="{{ $back }}">Go back</a>
            @endif
            @if ($isAdmin)
                <a class="btn btn-secondary" href="{{ $home }}">Admin home</a>
            @else
                <a class="btn btn-secondary" href="{{ route('market') }}">Explore the market</a>
            @endif
        </div>
    </section>
@endsection
