@props(['direction' => 'down', 'strokeWidth' => '2'])

<svg {{ $attributes }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $strokeWidth }}"
    stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    <path d="{{ $direction === 'right' ? 'm9 18 6-6-6-6' : 'm6 9 6 6 6-6' }}" />
</svg>
