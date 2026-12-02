{{-- Btw, the icon follows the text colour, so it also reads on inverted tooltips and popovers --}}
@props(['amount', 'icon' => 'opacity-70'])

<span {{ $attributes->class('inline-flex items-center gap-[0.3em] align-middle tabular-nums') }}>
    <x-icons.credit class="{{ $icon }} h-[0.85em] w-auto shrink-0" />
    {{ $amount }}
</span>
