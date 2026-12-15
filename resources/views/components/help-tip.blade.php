@use('Illuminate\Support\Str')

@props(['text'])

@php($tipId = 'help-tip-' . Str::uuid())

{{-- The tip is the button's description, not its label: full-sentence labels leak into a wrapping <legend>'s accessible name. --}}
<span {{ $attributes->class('tooltip tooltip-start inline-flex items-center gap-1') }} data-tip="{{ $text }}">
    {{ $slot }}
    <span class="sr-only" id="{{ $tipId }}" aria-hidden="true">{{ $text }}</span>
    <button class="text-foreground-muted hover:text-foreground" type="button" aria-label="Help"
        aria-describedby="{{ $tipId }}">
        <x-icons.info class="size-4" />
    </button>
</span>
