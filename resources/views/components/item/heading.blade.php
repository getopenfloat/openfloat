@use('App\Enums\SpecialVariant')
@use('Illuminate\Support\Str')

@props(['instance', 'snapshot' => null, 'href' => null, 'detailed' => false, 'title' => null, 'context' => null])

@php
    $variant = $instance->variant;
    $item = $variant->item;
    $name = $instance->nameWithoutExterior($snapshot);
    $color = $item->rarity?->color;
    $category = $item->category;
    $categoryName = $category->name === 'Other' ? $category->parent?->name ?? $category->name : $category->name;
    $subtitle =
        $instance->exterior()?->label() ?? trim(($item->rarity?->name ?? '') . ' ' . Str::singular($categoryName));

    // Items without a "|" (cases, keys...) show their category on the top line instead.
    $parts = explode(' | ', $name, 2);
    $top = isset($parts[1]) ? $parts[0] : Str::singular($categoryName);
    $finish = $parts[1] ?? $parts[0];

    $linkPrefix = isset($parts[1]) ? $parts[0] . ' | ' : '';
    $linkSuffix = collect([
        $variant->edition !== SpecialVariant::Normal ? $variant->edition->label() : null,
        $subtitle,
        $context,
    ])
        ->filter()
        ->implode(', ');
    // Screen readers hear the full name and context; the visible link stays just the finish.
    $linkLabel = $linkPrefix . $finish . ($linkSuffix !== '' ? ', ' . $linkSuffix : '');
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
            <p class="text-foreground-muted break-words">{{ $top }}</p>
            <h2 class="break-words text-lg font-bold" title="{{ $name }}">
                <a @class(['rarity-color' => $color, 'hover:underline' => $href]) @if ($href) href="{{ $href }}" @endif
                    @if ($color) style="--rarity-color: {{ $color }};" @endif>
                    @if ($href)
                        <span class="sr-only">{{ $linkLabel }}</span>
                    @endif
                    <span @if ($href) aria-hidden="true" @endif>{{ $finish }}</span>
                </a>
            </h2>
        @endif
        <p class="break-words">
            @if ($variant->edition !== SpecialVariant::Normal)
                <span class="{{ $variant->edition->color() }} mr-1 font-medium">{{ $variant->edition->label() }}</span>
            @endif
            <span class="text-foreground-muted">{{ $subtitle }}</span>
        </p>
        @if ($detailed && $title && $title !== $name && $title !== $snapshot?->observed_name)
            <p class="text-foreground-muted mt-2 break-words">“{{ $title }}”</p>
        @endif
    </div>
    {{ $slot }}
</div>
