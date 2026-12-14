@props(['item', 'variant' => null, 'caption' => null])

@php
    $image = \App\Support\Thumbnail::url($variant?->image ?: $item->image);
@endphp

<a {{ $attributes->class('flex min-w-0 flex-col items-center gap-1 text-center text-xs hover:opacity-80') }}
    href="{{ route('market', ['query' => $item->name, 'fulltext' => 0]) }}">
    @if ($image)
        <img class="size-16 object-contain" src="{{ $image }}" alt="" width="64" height="64"
            loading="lazy" decoding="async">
    @endif
    <span class="font-medium"><x-item.name :name="$item->name" :color="$item->rarity?->color" /></span>
    @if ($caption)
        <span class="text-foreground-muted">{{ $caption }}</span>
    @endif
</a>
