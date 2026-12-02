@props(['strokeWidth' => '1.75', 'snoozed' => false])

<svg {{ $attributes }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $strokeWidth }}"
    stroke-linecap="round" stroke-linejoin="round">
    @if ($snoozed)
        <path d="M8.7 3A6 6 0 0 1 18 8c0 2.2.2 3.8.6 5" />
        <path d="M17 17H3c0-2 3-2 3-9 0-.6.1-1.2.3-1.7" />
        <path d="m2 2 20 20" />
    @else
        <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9" />
    @endif
    <path d="M10 21h4" />
</svg>
