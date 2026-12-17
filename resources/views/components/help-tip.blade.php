@props(['text'])

@php($tipId = 'help-tip-' . crc32($text))

<span {{ $attributes->class('tooltip tooltip-start inline-flex items-center gap-1') }} data-tip="{{ $text }}">
    {{ $slot }}
    <span class="sr-only" id="{{ $tipId }}" aria-hidden="true">{{ $text }}</span>
    <button class="text-foreground-muted hover:text-foreground" type="button" aria-label="Help"
        aria-describedby="{{ $tipId }}">
        <x-icons.info class="size-4" />
    </button>
</span>
