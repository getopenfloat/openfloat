{{-- Tabs as plain links. tabs: [label, url, current, optional count]; label names them for screen readers. --}}
@props(['tabs', 'label'])

<nav {{ $attributes->class('tabs') }} aria-label="{{ $label }}">
    @foreach ($tabs as $tab)
        @php([$text, $url, $current] = $tab)
        <a class="tab" href="{{ $url }}"
            @if ($current) aria-current="page" @endif>{{ $text }}
            @isset($tab[3])
                <span class="badge {{ $current ? 'badge-primary' : '' }} rounded-full">{{ $tab[3] }}</span>
            @endisset
        </a>
    @endforeach
</nav>
