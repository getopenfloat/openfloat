@props(['title'])

<details {{ $attributes->class(['group', 'rounded-xl', 'border', 'border-border', 'bg-card']) }}>
    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 px-4 py-3 font-semibold">
        {{ $title }}
        <svg class="size-4 shrink-0 transition-transform group-open:rotate-180 motion-reduce:transition-none"
            viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
            stroke-linejoin="round" aria-hidden="true">
            <path d="m6 9 6 6 6-6" />
        </svg>
    </summary>
    <div class="text-foreground-muted px-4 pb-4 text-sm">
        {{ $slot }}
    </div>
</details>
