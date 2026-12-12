@php
    $snapshot = $listing->snapshot;
    $instance = $snapshot->instance;
    $variant = $instance->variant;
    $item = $variant->item;
    $category = $item->category;
    $itemDescription = trim(strip_tags(str_replace('\n', "\n", $item->description ?? '')));

    $tradeStatus = null;
    if ($snapshot->tradable === false) {
        $tradeStatus = 'Not tradable';
    } elseif ($snapshot->tradable_after?->isFuture()) {
        $tradeStatus = $snapshot->tradable_after->format('d M Y, H:i');
    }

    $properties = array_filter(
        [
            'Edition' => $variant->edition->label(),
            'Exterior' => $instance->exterior()?->label(),
            'Rarity' => $item->rarity?->name,
            'Category' => array_filter([$category->parent?->name, $category->name]),
            'Pattern seed' => $instance->pattern_seed,
            'Kills' => $snapshot->counter,
            'Name tag' => $snapshot->custom_name,
            'Team' => $item->team,
            'Phase' => $item->phase,
            'Effect' => $item->effect,
            'Tint' => $item->tint,
            'Trade status' => $tradeStatus,
        ],
        'filled',
    );
@endphp

<x-panel title="Properties">
    <dl class="grid gap-x-8 gap-y-2 text-sm sm:grid-cols-2">
        @foreach ($properties as $label => $value)
            <div class="flex justify-between gap-4">
                <dt class="text-foreground-muted shrink-0">{{ $label }}</dt>
                <dd class="flex min-w-0 flex-wrap items-center justify-end gap-1 text-right font-medium">
                    @foreach ((array) $value as $part)
                        @if (!$loop->first)
                            <x-icons.chevron direction="right" class="size-3.5 opacity-60" />
                        @endif
                        @if ($label === 'Trade status' && $snapshot->tradable !== false && $snapshot->tradable_after?->isFuture())
                            <span class="min-w-0 truncate" title="Tradable after {{ $part }}">Tradable after
                                <time data-local-time
                                    datetime="{{ $snapshot->tradable_after->toIso8601String() }}">{{ $part }}</time></span>
                        @else
                            <span class="min-w-0 truncate" title="{{ $part }}">{{ $part }}</span>
                        @endif
                    @endforeach
                </dd>
            </div>
        @endforeach
    </dl>
</x-panel>

@if (filled($listing->description) || filled($itemDescription))
    <x-panel title="About this item">
        <div class="flex flex-col gap-3 text-sm">
            @if (filled($listing->description))
                <p class="whitespace-pre-line break-words">{{ $listing->description }}</p>
            @endif
            @if (filled($itemDescription))
                <p class="text-foreground-muted whitespace-pre-line break-words">{{ $itemDescription }}</p>
            @endif
        </div>
    </x-panel>
@endif
