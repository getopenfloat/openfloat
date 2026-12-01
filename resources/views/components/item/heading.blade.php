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
@endphp

<div class="flex items-start justify-between gap-3">
    <div class="min-w-0">
        @if ($detailed)
            <h1 class="text-2xl font-bold"><x-item.name :name="$name" :color="$color" /></h1>
        @else
            <h2 class="truncate text-lg font-bold">
                @if ($href)
                    <a class="hover:underline" href="{{ $href }}"><x-item.name :name="$name"
                            :color="$color" /></a>
                @else
                    <x-item.name :name="$name" :color="$color" />
                @endif
            </h2>
        @endif
        <p>
            @if ($variant->edition !== SpecialVariant::Normal)
                <span
                    @if ($variant->edition === SpecialVariant::StatTrak) class="text-orange-700 tooltip dark:text-orange-400" data-tip="This skin tracks its kills" @endif>{{ $variant->edition->label() }}</span>
            @endif
            <span class="text-foreground-muted">{{ $subtitle }}</span>
        </p>
        @if ($detailed && $title && $title !== $name)
            <p class="text-foreground-muted mt-1 break-words">“{{ $title }}”</p>
        @endif
    </div>
    {{ $slot }}
</div>
