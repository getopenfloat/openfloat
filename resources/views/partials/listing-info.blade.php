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
        $tradeStatus = 'Tradable after ' . $snapshot->tradable_after->format('d M Y');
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

<section class="border-border bg-card rounded-xl border p-4">
    <p class="text-foreground-muted text-xs">Sold by</p>
    <a class="block truncate font-semibold hover:underline"
        href="{{ route('profile.show', $listing->seller) }}">{{ $listing->seller->display_name }}</a>
    <p class="text-foreground-muted text-xs">Member since {{ $listing->seller->created_at->format('M Y') }}</p>
</section>

@if (filled($listing->description) || filled($itemDescription))
    <section class="border-border bg-card flex flex-col gap-3 rounded-xl border p-4 text-sm">
        @if (filled($listing->description))
            <p class="whitespace-pre-line break-words">{{ $listing->description }}</p>
        @endif
        @if (filled($itemDescription))
            <p class="text-foreground-muted whitespace-pre-line break-words">{{ $itemDescription }}</p>
        @endif
    </section>
@endif

<x-panel title="Properties">
    <dl class="flex flex-col gap-2 text-sm">
        @foreach ($properties as $label => $value)
            <div class="flex justify-between gap-4">
                <dt class="text-foreground-muted shrink-0">{{ $label }}</dt>
                <dd class="flex min-w-0 flex-wrap items-center justify-end gap-1 text-right font-medium">
                    @foreach ((array) $value as $part)
                        @if (!$loop->first)
                            <x-icons.chevron direction="right" class="size-3.5 opacity-60" />
                        @endif
                        <span class="min-w-0 truncate" title="{{ $part }}">{{ $part }}</span>
                    @endforeach
                </dd>
            </div>
        @endforeach
    </dl>
</x-panel>
