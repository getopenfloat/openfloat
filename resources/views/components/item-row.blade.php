{{-- One item as a wide row. With href the whole row is a link, so give other links inside it `relative`. --}}
@props(['variant', 'name', 'href' => null, 'aside' => null])

<li {{ $attributes->class(['card relative flex items-center gap-4 p-3 text-sm']) }}>
    <img class="bg-secondary/50 size-14 shrink-0 rounded-lg object-contain p-1"
        src="{{ \App\Support\Thumbnail::url($variant->image ?: $variant->item->image) }}" alt="" width="56"
        height="56" loading="lazy">
    <div class="min-w-0 flex-1">
        @if ($href)
            <a class="block truncate text-base font-semibold before:absolute before:inset-0 before:rounded-xl"
                href="{{ $href }}">{{ $name }}</a>
        @else
            <p class="truncate text-base font-semibold">{{ $name }}</p>
        @endif
        <div class="text-foreground-muted">{{ $slot }}</div>
    </div>
    @if ($aside)
        <div class="flex shrink-0 flex-col items-end gap-1.5">{{ $aside }}</div>
    @endif
</li>
