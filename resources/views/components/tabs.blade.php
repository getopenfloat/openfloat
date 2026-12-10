{{-- Tabs as plain links. tabs: [label, url, current]; label names them for screen readers. --}}
@props(['tabs', 'label'])

<nav {{ $attributes->class('tabs') }} aria-label="{{ $label }}">
    @foreach ($tabs as [$text, $url, $current])
        <a class="tab" href="{{ $url }}"
            @if ($current) aria-current="page" @endif>{{ $text }}</a>
    @endforeach
</nav>
