{{-- Page title with an optional back link, to My area unless backLabel names another page. --}}
@props(['title', 'description' => null, 'back' => null, 'backLabel' => 'My area'])

<div {{ $attributes->class('mb-4 flex flex-wrap items-end justify-between gap-4') }}>
    <div>
        @if ($back)
            <a class="text-foreground-muted hover:text-foreground mb-1 inline-flex items-center gap-1 text-sm font-medium"
                href="{{ $back }}"><x-icons.chevron class="size-4" direction="left" />{{ $backLabel }}</a>
        @endif
        <h1 class="text-3xl font-bold">{{ $title }}</h1>
        @if ($description)
            <p class="text-foreground-muted mt-1">{{ $description }}</p>
        @endif
    </div>
    {{ $slot }}
</div>
