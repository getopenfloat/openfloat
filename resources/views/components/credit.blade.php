{{-- Btw, the icon follows the text colour, so it also reads on inverted tooltips and popovers.
     Plain inline text (not flex), so the amount shares the baseline of the text around it. --}}
@props(['amount', 'icon' => 'opacity-70'])

<span {{ $attributes->class('whitespace-nowrap tabular-nums') }}><x-icons.credit
        class="{{ $icon }} mr-[0.1em] inline-block h-[0.85em] w-auto align-[-0.08em]" /><span
        data-credit-amount>{{ $amount }}</span></span>
