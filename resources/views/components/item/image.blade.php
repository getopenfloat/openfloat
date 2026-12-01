@use('Illuminate\Support\Str')

@props(['instance', 'snapshot' => null, 'href' => null, 'description' => '', 'detailed' => false])

@php
    $item = $instance->variant->item;
    $image = $instance->variant->image ?: $item->image;
    $name = $snapshot?->observed_name ?? $item->name;
    $description = trim($description);
    $inspectLink = trim($snapshot->inspect_link ?? '');
    if (Str::startsWith($inspectLink, 'steam://')) {
        $inspectLink = null;
    }
@endphp

<div @class([
    'relative',
    'h-80 sm:h-96' => $detailed,
    'h-42' => !$detailed,
])>
    <a class="block h-full w-full" @if ($href) href="{{ $href }}" @endif>
        @if ($image)
            <img class="h-full w-full object-contain" src="{{ $image }}" alt="{{ $name }}"
                width="{{ $detailed ? 640 : 256 }}" height="{{ $detailed ? 384 : 168 }}"
                @if (!$detailed) loading="lazy" @endif decoding="async">
        @else
            <span class="text-foreground-muted">No image available</span>
        @endif
    </a>
    {{ $slot }}

    <div class="absolute bottom-1 right-0 flex flex-col gap-1">
        @if (!$detailed && $description !== '')
            <div class="tooltip tooltip-end" data-tip="{{ $description }}">
                <button class="btn btn-ghost btn-xs btn-square" type="button" aria-label="Listing description">
                    <x-icons.info class="size-4" />
                </button>
            </div>
        @endif
        @if ($inspectLink)
            <a @class([
                'btn btn-ghost btn-xs tooltip tooltip-end',
                'btn-square' => !$detailed,
            ]) href="{{ $inspectLink }}" target="_blank" rel="noopener noreferrer"
                aria-label="Inspect item" data-tip="Inspect item">
                <x-icons.search class="size-4" />
                @if ($detailed)
                    Inspect
                @endif
            </a>
        @elseif (!$detailed)
            <button class="btn btn-ghost btn-xs btn-square" type="button" disabled aria-label="Inspect unavailable">
                <x-icons.search class="size-4" />
            </button>
        @endif
    </div>

    <div class="pointer-events-none absolute bottom-2 left-0 flex w-4/5 max-w-72 flex-col items-start gap-1">
        <x-attachment-list :attachments="$snapshot?->attachments ?? collect()" />
    </div>
</div>
