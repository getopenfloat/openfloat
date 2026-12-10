@props(['title', 'description' => null])

<section {{ $attributes->class('border-border bg-card rounded-xl border p-5') }}>
    <h2 class="text-lg font-bold">{{ $title }}</h2>
    @if ($description)
        <p class="text-foreground-muted mt-1 text-sm">{{ $description }}</p>
    @endif
    <div class="mt-4">{{ $slot }}</div>
</section>
