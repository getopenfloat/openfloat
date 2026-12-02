@props([
    'url',
    'id',
    'label',
    'triggerClass' => 'cursor-help underline decoration-dotted underline-offset-4',
    'href' => null,
])

{{-- Adapted from https://developer.mozilla.org/en-US/docs/Web/API/Popover_API/Using#creating_declarative_popovers --}}
<div {{ $attributes }} data-remote-popover data-popover-url="{{ $url }}">
    @if ($href)
        <a class="{{ $triggerClass }}" href="{{ $href }}" data-popover-trigger>{{ $trigger }}</a>
    @else
        <button class="{{ $triggerClass }}" type="button" popovertarget="{{ $id }}"
            data-popover-trigger>{{ $trigger }}</button>
    @endif
    <div class="fixed inset-auto m-0 w-max max-w-56 border-0 bg-transparent p-0 pb-2" id="{{ $id }}" popover
        data-popover-panel>
        <div class="popover-content max-h-64 overflow-y-auto text-center">
            <h3 class="mb-1 break-words">{{ $label }}</h3>
            <div data-popover-content></div>
        </div>
    </div>
</div>
