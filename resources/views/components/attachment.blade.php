@props(['attachment'])

@php
    $attachmentItem = $attachment->variant->item;
    $attachmentImage = \App\Support\Thumbnail::url($attachment->variant->image ?: $attachmentItem->image);
    $opacity = 1 - ($attachment->wear ?? 0);
@endphp

<li {{ $attributes->class('pointer-events-auto') }}>
    <x-remote-popover :url="route('variants.market', $attachment->variant)" :id="'attachment-' . $attachment->id" :label="$attachmentItem->name" :href="route('market', ['query' => $attachmentItem->name, 'fulltext' => 0])"
        trigger-class="block w-full rounded">
        <x-slot:trigger>
            <span class="relative block">
                @if ($attachment->wear > 0)
                    <span
                        class="bg-border/80 text-foreground-muted absolute right-0 top-0 z-10 h-3 rounded px-0.5 text-[8px]">{{ round($attachment->wear * 100, 2) }}%</span>
                @endif
                @if ($attachmentImage)
                    <img class="aspect-square w-full object-contain" src="{{ $attachmentImage }}"
                        alt="{{ $attachmentItem->name }}" width="36" height="36"
                        style="opacity: {{ $opacity + 0.1 }};">
                @else
                    <span class="text-xs">{{ $attachmentItem->name }}</span>
                @endif
            </span>
        </x-slot:trigger>
    </x-remote-popover>
</li>
