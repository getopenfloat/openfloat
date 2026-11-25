@props(['label', 'value', 'trend' => null, 'compact' => false, 'suffix' => ''])

<div {{ $attributes->class(['border-border bg-card rounded-xl border p-5']) }}>
    <h2 class="text-lg font-medium">{{ $label }}</h2>
    @php
        [$digits, $unit] = $compact
            ? \App\Support\Format::compactParts($value, $suffix)
            : [number_format($value), $suffix];
    @endphp
    <p class="mt-3 text-5xl font-semibold tabular-nums">{{ $digits }}@if ($unit !== '')
            <span class="ml-0.5 text-2xl font-medium opacity-70">{{ $unit }}</span>
        @endif
    </p>
    @isset($trend)
        @php
            $direction = $trend['percentage'] <=> 0;
            $trendLabel =
                ($direction > 0 ? '+' : ($direction < 0 ? '-' : '')) .
                rtrim(rtrim(number_format(abs($trend['percentage']), 1, '.', ''), '0'), '.') .
                '% in the last 7 days';
        @endphp
        <p @class([
            'mt-1 flex items-center gap-1.5 text-xs',
            'text-success' => $direction > 0,
            'text-destructive' => $direction < 0,
            'text-foreground/70' => $direction === 0,
        ])>
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" class="size-4 shrink-0" viewBox="0 0 24 24"
                fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                aria-hidden="true">
                @if ($direction > 0)
                    <path d="M16 7h6v6" />
                    <path d="m22 7-8.5 8.5-5-5L2 17" />
                @elseif ($direction < 0)
                    <path d="M16 17h6v-6" />
                    <path d="m22 17-8.5-8.5-5 5L2 7" />
                @else
                    <path d="M18 8L22 12L18 16" />
                    <path d="M2 12H22" />
                @endif
            </svg>
            <span>{{ $trendLabel }}</span>
        </p>
    @endisset
</div>
