@use('Illuminate\Support\Str')
@use('App\Enums\SpecialVariant')
@use('App\Enums\ListingKind')

@props(['listing', 'linked' => true])

@php
    $snapshot = $listing->snapshot;
    $instance = $snapshot->instance;
    $isOwner = (string) auth()->id() === (string) $instance->user_id;
    $variant = $instance->variant;
    $item = $variant->item;
    $image = $variant->image ?: $item->image;
    $name = $snapshot->observed_name;
    $nameParts = explode(' | ', $name, 2);
    $edition = $variant->edition === SpecialVariant::Normal ? null : $variant->edition->label();
    $exteriorLabel = $instance->exterior()?->label();
    $category = $item->category;
    $categoryName = $category->name === 'Other' ? $category->parent?->name ?? $category->name : $category->name;
    // Items without an exterior, such as stickers, use their rarity and category instead.
    $subtitle = $exteriorLabel ?: trim(($item->rarity?->name ?? '') . ' ' . Str::singular($categoryName));
    $inspectLink = trim($snapshot->inspect_link ?? '');
    if (Str::startsWith($inspectLink, 'steam://')) {
        $inspectLink = null;
    }
    $description = trim($listing->description);
    $isAuction = $listing->kind === ListingKind::Auction;
    $attachments = $snapshot->attachments
        ->sortBy('attachment_index')
        ->groupBy(fn($attachment) => $attachment->variant->item->category->attachment_kind->value);
@endphp

<article {{ $attributes->class(['rounded-xl', 'min-w-0', 'bg-card', 'shadow']) }}>
    <div class="flex flex-col gap-2 px-4 py-5 text-sm">
        <h2 class="-mb-1 truncate text-lg font-bold leading-5">
            @if ($linked)
                <a class="hover:underline" href="{{ route('listings.show', $listing) }}">
            @endif
            @if (count($nameParts) === 2)
                <span>{{ $nameParts[0] }} |</span>
            @endif
            <span
                @if ($item->rarity?->color) class="rarity-color" style="--rarity-color: {{ $item->rarity->color }};" @endif>{{ $nameParts[1] ?? $nameParts[0] }}</span>
            @if ($linked)
                </a>
            @endif
        </h2>
        <p>
            @if ($edition)
                <span
                    @if ($variant->edition === \App\Enums\SpecialVariant::StatTrak) class="text-orange-700 tooltip dark:text-orange-400" data-tip="This skin tracks its kills" @endif>{{ $edition }}</span>
            @endif
            @if ($subtitle)
                <span class="text-foreground/60">{{ $subtitle }}</span>
            @endif
        </p>
        <div class="h-42 relative flex">
            <a class="h-full w-full"
                @if ($linked) href="{{ route('listings.show', $listing) }}" @endif>
                @if ($image)
                    <img class="h-full w-full object-contain" src="{{ $image }}" alt="{{ $name }}"
                        width="256" height="168" loading="lazy" decoding="async">
                @else
                    <span class="text-foreground/60">No image available</span>
                @endif
            </a>
            @if ($isAuction)
                <button class="btn btn-ghost btn-xs absolute right-0 top-0 gap-1" type="button"
                    aria-label="Follow auction">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"
                        stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path
                            d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8L12 21l8.8-8.6a5.5 5.5 0 0 0 0-7.8Z" />
                    </svg>
                    <span class="tabular-nums">{{ $listing->followers_count }}</span>
                </button>
            @endif
            <div class="absolute bottom-1 right-0 flex flex-col gap-1">
                @if ($description !== '')
                    <div class="tooltip tooltip-end" data-tip="{{ $description }}">
                        <button class="btn btn-ghost btn-xs btn-square" type="button" aria-label="Listing description">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="12" cy="12" r="9" />
                                <path d="M12 11v6M12 7h.01" />
                            </svg>
                        </button>
                    </div>
                @endif
                @if ($inspectLink)
                    <a class="btn btn-ghost btn-xs btn-square tooltip tooltip-end" href="{{ $inspectLink }}"
                        target="_blank" rel="noopener noreferrer" aria-label="Inspect item" data-tip="Inspect item">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="10.5" cy="10.5" r="6.5" />
                            <path d="m16 16 5 5" />
                        </svg>
                    </a>
                @else
                    <button class="btn btn-ghost btn-xs btn-square" type="button" disabled
                        aria-label="Inspect unavailable">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="10.5" cy="10.5" r="6.5" />
                            <path d="m16 16 5 5" />
                        </svg>
                    </button>
                @endif
            </div>
            {{-- Attachments --}}
            <div class="pointer-events-none absolute bottom-2 left-0 right-8 flex flex-col items-start">
                @foreach (['patch', 'charm', 'sticker'] as $kind)
                    @if ($attachments->has($kind))
                        <ul class="grid w-full grid-cols-5 items-end gap-1">
                            @foreach ($attachments[$kind] as $attachment)
                                <x-attachment :listing="$listing" :attachment="$attachment" />
                            @endforeach
                        </ul>
                    @endif
                @endforeach
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-xl font-bold tabular-nums">{{ $listing->currentPrice() }} <span
                    class="text-sm font-normal">USD</span></p>
            @unless ($isOwner)
                @if ($linked)
                    <a class="btn btn-xs" href="{{ route('listings.show', $listing) }}">
                        {{ $isAuction ? 'Place bid' : 'Buy now' }}
                    </a>
                @else
                    <button class="btn btn-xs" type="button" disabled>{{ $isAuction ? 'Place bid' : 'Buy now' }}</button>
                @endif
            @endunless
        </div>

        @if ($instance->float_value !== null)
            <div class="tooltip relative h-2"
                data-tip="Float range: {{ $item->min_float }} to {{ $item->max_float }}">
                <div class="h-full overflow-hidden rounded-full">
                    <div class="flex h-full"
                        style="clip-path: inset(0 {{ (1 - $item->max_float) * 100 }}% 0 {{ $item->min_float * 100 }}%)">
                        <div class="w-[7%] bg-green-500" title="Factory New"></div>
                        <div class="w-[8%] bg-lime-500" title="Minimal Wear"></div>
                        <div class="w-[23%] bg-yellow-400" title="Field-Tested"></div>
                        <div class="w-[7%] bg-orange-500" title="Well-Worn"></div>
                        <div class="w-[55%] bg-red-500" title="Battle-Scarred"></div>
                    </div>
                </div>
                <div class="bg-foreground ring-card absolute top-1/2 h-3 w-1 -translate-x-1/2 -translate-y-1/2 rounded-full ring-2"
                    style="left: {{ $instance->float_value * 100 }}%"></div>
            </div>
        @endif

        @if ($instance->float_value !== null || $instance->pattern_seed !== null)
            <div class="flex flex-wrap items-center justify-between gap-3">
                @if ($instance->float_value !== null)
                    <span class="tooltip" data-tip="Float value">{{ $instance->float_value }}</span>
                @endif
                @if ($instance->pattern_seed !== null)
                    <span class="tooltip" data-tip="Pattern seed">#{{ $instance->pattern_seed }}</span>
                @endif
            </div>
        @endif

        @if ($isAuction)
            <div class="flex flex-wrap items-center justify-between gap-2">
                <x-remote-popover :url="route('listings.bids', $listing)" :id="'bids-' . $listing->id" label="Bid history">
                    <x-slot:trigger>
                        {{ $listing->bids_count }} {{ $listing->bids_count === 1 ? 'bid' : 'bids' }}
                    </x-slot:trigger>
                </x-remote-popover>
                <x-auction-countdown :listing="$listing"></x-auction-countdown>
            </div>
        @endif
    </div>
</article>
