@props(['image' => null, 'name', 'color' => null, 'subtitle' => null])

<li class="card flex flex-col p-4">
    <div class="flex h-32 items-center justify-center">
        @if ($image)
            <img class="h-full w-full object-contain" src="{{ $image }}" alt="" loading="lazy">
        @endif
    </div>
    <div class="mt-3 font-semibold"><x-item.name :name="$name" :color="$color" /></div>
    @if ($subtitle)
        <div class="text-foreground-muted text-sm">{{ $subtitle }}</div>
    @endif
    <div class="mt-auto pt-4">{{ $slot }}</div>
</li>
