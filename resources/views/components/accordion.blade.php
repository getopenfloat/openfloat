@props(['title'])

<details {{ $attributes->class(['rounded-xl', 'border', 'border-border', 'bg-card']) }}>
    <summary class="cursor-pointer px-4 py-3 font-semibold">{{ $title }}</summary>
    <div class="text-foreground/70 px-4 pb-4">
        {{ $slot }}
    </div>
</details>
