@props(['instance'])

@php($item = $instance->variant->item)

@if ($instance->float_value !== null || $instance->pattern_seed !== null)
    <div class="flex flex-col gap-2">
        @if ($instance->float_value !== null)
            <x-wear-bar class="tooltip" :float="$instance->float_value" :min="$item->min_float" :max="$item->max_float"
                data-tip="Float range: {{ $item->min_float }} to {{ $item->max_float }}" />
        @endif
        <div class="flex flex-wrap justify-between gap-3 tabular-nums">
            @if ($instance->float_value !== null)
                <span class="tooltip tooltip-start" data-tip="Float value">{{ $instance->float_value }}</span>
            @endif
            @if ($instance->pattern_seed !== null)
                <span class="tooltip tooltip-end" data-tip="Pattern seed">#{{ $instance->pattern_seed }}</span>
            @endif
        </div>
    </div>
@endif
