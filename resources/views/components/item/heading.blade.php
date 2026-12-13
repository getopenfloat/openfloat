@use('App\Enums\SpecialVariant')
@use('Illuminate\Support\Str')

@props(['instance', 'snapshot' => null, 'href' => null, 'detailed' => false, 'title' => null])

@php
    $variant = $instance->variant;
    $item = $variant->item;
    $name = $snapshot?->observed_name ?? $item->name;
    $color = $item->rarity?->color;
    $category = $item->category;
    $categoryName = $category->name === 'Other' ? $category->parent?->name ?? $category->name : $category->name;
    $subtitle =
        $instance->exterior()?->label() ?? trim(($item->rarity?->name ?? '') . ' ' . Str::singular($categoryName));

    // Items without a "|" (cases, keys...) show their category on the top line instead.
    $parts = explode(' | ', $name, 2);
    $top = isset($parts[1]) ? $parts[0] : Str::singular($categoryName);
    $finish = $parts[1] ?? $parts[0];
@endphp

<div class="flex items-start justify-between gap-3">
    <div class="min-w-0">
        @if ($detailed)
            <h1 class="text-3xl font-bold">
                <span class="text-foreground-muted block truncate text-base font-normal">{{ $top }}</span>
                <span
                    @if ($color) class="rarity-color" style="--rarity-color: {{ $color }};" @endif>{{ $finish }}</span>
            </h1>
        @else
            <p class="text-foreground-muted truncate">{{ $top }}</p>
            <h2 class="truncate text-lg font-bold" title="{{ $name }}">
                <a @class(['rarity-color' => $color, 'hover:underline' => $href]) @if ($href) href="{{ $href }}" @endif
                    @if ($color) style="--rarity-color: {{ $color }};" @endif>{{ $finish }}</a>
            </h2>
        @endif
        <p class="truncate">
            @if ($variant->edition !== SpecialVariant::Normal)
                <span class="{{ $variant->edition->color() }} mr-1 font-medium">{{ $variant->edition->label() }}</span>
            @endif
            <span class="text-foreground-muted">{{ $subtitle }}</span>
        </p>
        @if ($detailed && $title && $title !== $name)
            <p class="text-foreground-muted mt-2 break-words">“{{ $title }}”</p>
        @endif
    </div>
    {{ $slot }}
</div>
