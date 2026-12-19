@use('App\Enums\ItemOrigin')
@use('Illuminate\Support\Str')

@props(['instance', 'snapshot' => null, 'href' => null, 'description' => '', 'detailed' => false])

@php
    $item = $instance->variant->item;
    $image = $instance->variant->image ?: $item->image;
    $name = $snapshot?->observed_name ?? $item->name;
    $description = trim($description);
    $inspectLink = trim($snapshot->inspect_link ?? '');
@endphp

<div @class([
    'bg-secondary/50 relative rounded-lg',
    'aspect-square sm:aspect-[5/3]' => $detailed,
    'aspect-[3/2]' => !$detailed,
])>
    <a @class([
        'absolute inset-0 flex items-center justify-center',
        'p-6' => $detailed,
        'p-3' => !$detailed,
    ])
        @if ($href) href="{{ $href }}" tabindex="-1" aria-hidden="true" @endif>
        @if ($image)
            <img class="h-full w-full object-contain" src="{{ $image }}" alt="{{ $name }}"
                width="{{ $detailed ? 640 : 256 }}" height="{{ $detailed ? 384 : 168 }}"
                @if (!$detailed) loading="lazy" @endif decoding="async">
        @else
            <span class="text-foreground-muted">No image available</span>
        @endif
    </a>

    <div class="pointer-events-none absolute inset-x-1 top-1 flex flex-wrap items-start justify-between gap-1">
        <div class="pointer-events-auto flex items-center gap-2 p-1">
            {{ $badge ?? '' }}
            @if ($instance->origin === ItemOrigin::Steam)
                <span class="tooltip tooltip-start text-foreground/60" data-tip="Imported from Steam">
                    <x-icons.steam class="size-4" />
                </span>
            @endif
        </div>
        <div class="pointer-events-auto ml-auto">{{ $slot }}</div>
    </div>

    <div class="absolute bottom-1 right-1 flex flex-col gap-1">
        @if (!$detailed && $description !== '')
            <div class="tooltip tooltip-end" data-tip="{{ $description }}">
                <button class="btn btn-ghost btn-xs btn-square" type="button" aria-label="Listing description">
                    <x-icons.info class="size-4" />
                </button>
            </div>
        @endif
        @if ($inspectLink)
            <a @class([
                'btn btn-xs tooltip tooltip-end',
                'btn-ghost btn-square' => !$detailed,
            ]) href="{{ $inspectLink }}"
                @unless (Str::startsWith($inspectLink, 'steam://')) target="_blank" rel="noopener noreferrer" @endunless
                aria-label="Inspect in game" data-tip="Inspect in game">
                <x-icons.search class="size-4" />
                @if ($detailed)
                    Inspect in game
                @endif
            </a>
        @endif
    </div>

    <div class="pointer-events-none absolute bottom-2 left-2 flex w-4/5 max-w-72 flex-col items-start gap-1">
        <x-attachment-list :attachments="$snapshot?->attachments ?? collect()" />
    </div>
</div>
