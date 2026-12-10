{{-- Empty message with an optional mascot (image: a name from public/images/mascot) and buttons in `actions`. --}}
@props(['title', 'image' => null, 'actions' => null])

<div
    {{ $attributes->class('border-border bg-card flex flex-col items-center rounded-xl border px-6 py-10 text-center') }}>
    @if ($image)
        <img class="mb-4 w-32" src="{{ asset('images/mascot/' . $image . '.webp') }}" width="512" height="512"
            alt="" loading="lazy">
    @endif
    <h2 class="text-lg font-semibold">{{ $title }}</h2>
    @if ($slot->hasActualContent())
        <p class="text-foreground-muted mt-1 max-w-md">{{ $slot }}</p>
    @endif
    @if ($actions)
        <div class="mt-5 flex flex-wrap justify-center gap-2">{{ $actions }}</div>
    @endif
</div>
