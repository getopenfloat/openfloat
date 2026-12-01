@props(['name', 'color' => null])

@php($parts = explode(' | ', $name, 2))

@isset($parts[1])
    <span>{{ $parts[0] }} |</span>
@endisset
<span
    @if ($color) class="rarity-color" style="--rarity-color: {{ $color }};" @endif>{{ $parts[1] ?? $parts[0] }}</span>
