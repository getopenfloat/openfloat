@use('App\Support\Format')

@props(['label', 'value', 'trend' => null, 'compact' => false, 'credit' => false])

<div {{ $attributes->class(['border-border bg-card rounded-xl border p-5']) }}>
    <h2 class="text-lg font-medium">{{ $label }}</h2>
    @php
        $digits = $compact ? Format::compact($value) : number_format($value);
    @endphp
    <p class="mt-3 text-5xl font-semibold tabular-nums">
        @if ($credit)
            <x-credit :amount="$digits" icon="text-2xl opacity-70" />
        @else
            {{ $digits }}
        @endif
    </p>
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
                ' in the last 7 days';
        @endphp
        <p @class([
            'mt-1 flex items-center gap-1.5 text-xs',
            'text-success' => $direction > 0,
            'text-destructive' => $direction < 0,
            'text-foreground/70' => $direction === 0,
        ])>
            <x-dynamic-component :component="$trendIcon" class="size-4 shrink-0" />
            <span>{{ $trendLabel }}</span>
        </p>
    @endisset
</div>
