{{-- Admin page links only; the theme toggle and logout come from the layout's account nav. --}}
<nav {{ $attributes->class(['flex flex-wrap items-center gap-1']) }} aria-label="Administration">
    @foreach (['home' => 'Home', 'users' => 'Users', 'listings' => 'Listings', 'reports' => 'Reports'] as $page => $label)
        @if (Route::has('admin.' . $page))
            <a @class([
                'btn btn-ghost btn-sm justify-start',
                'bg-background' => request()->routeIs('admin.' . $page),
            ]) href="{{ route('admin.' . $page) }}"
                @if (request()->routeIs('admin.' . $page)) aria-current="page" @endif>{{ $label }}</a>
        @else
            <span class="px-3 py-1.5 text-sm font-semibold opacity-50" aria-disabled="true">{{ $label }}</span>
        @endif
    @endforeach
</nav>
