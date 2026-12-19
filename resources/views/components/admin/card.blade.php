@use('App\Support\Format')

@props([
    'label',
    'value',
    'trend' => null,
    'compact' => false,
    'credit' => false,
    'icon' => null,
    'highlight' => false,
    'hint' => null,
])

<div {{ $attributes->class(['card min-w-0 p-3 sm:p-5']) }}>
    <h2 class="text-foreground-muted flex items-center justify-between gap-1 text-sm font-medium sm:text-base">
        {{ $label }}
        @if ($icon)
            <x-dynamic-component :component="'icons.' . $icon" class="size-4 shrink-0 sm:size-5" />
        @endif
    </h2>
    @php
        $digits = $compact ? Format::compact($value) : number_format($value);
    @endphp
    <p @class([
        'mt-1 text-2xl font-semibold tabular-nums sm:text-3xl',
        'text-info' => $highlight,
    ])>
        @if ($credit)
            <x-credit :amount="$digits" icon="text-2xl opacity-70" />
        @else
            {{ $digits }}
        @endif
    </p>
    @if ($hint)
        <p class="text-foreground-muted mt-1 text-xs sm:text-sm">{{ $hint }}</p>
    @endif
    @isset($trend)
        @php
            $direction = $trend['percentage'] <=> 0;
            $trendIcon = match ($direction) {
                1 => 'icons.trend-up',
                -1 => 'icons.trend-down',
                default => 'icons.arrow-right',
            };
            $trendLabel =
                ($direction > 0 ? '+' : ($direction < 0 ? '-' : '')) .
                Format::percentage(abs($trend['percentage'])) .
                ' over 7 days';
        @endphp
        <p @class([
            'mt-1 flex items-center gap-1.5 text-xs',
            'text-primary' => $direction > 0,
            'text-destructive' => $direction < 0,
            'text-foreground/70' => $direction === 0,
        ])>
            <x-dynamic-component :component="$trendIcon" class="size-4 shrink-0" />
            <span>{{ $trendLabel }}</span>
        </p>
    @endisset
</div>
