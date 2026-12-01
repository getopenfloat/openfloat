@props(['title'])

<section {{ $attributes->class('border-border bg-card rounded-xl border p-5') }}>
    <h2 class="mb-4 text-lg font-bold">{{ $title }}</h2>
    {{ $slot }}
</section>
