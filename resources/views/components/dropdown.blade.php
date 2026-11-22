@props(['id'])

<div class="relative" data-dropdown>
    <button {{ $trigger->attributes->class('btn btn-sm') }} type="button" data-dropdown-trigger aria-expanded="false"
        aria-controls="{{ $id }}">
        {{ $trigger }}
    </button>
    <div {{ $attributes->class('pt-2') }} id="{{ $id }}" data-dropdown-panel hidden>
        <div class="border-border bg-card rounded-lg border shadow-lg">
            {{ $slot }}
        </div>
    </div>
</div>
