@use('App\Support\Format')

@props(['instance', 'detailed' => false])

@php($item = $instance->variant->item)

@if ($instance->float_value !== null || $instance->pattern_seed !== null)
    <div {{ $attributes->class('flex flex-col gap-2') }}>
        @if ($instance->float_value !== null)
            <x-wear-bar class="tooltip" :float="$instance->float_value" :min="$item->min_float" :max="$item->max_float"
                data-tip="Float range: {{ $item->min_float }} to {{ $item->max_float }}" />
        @endif
        <div @class([
            'flex flex-wrap justify-between gap-x-3 tabular-nums',
            'text-base' => $detailed,
        ])>
            @if ($instance->float_value !== null)
                <span class="tooltip tooltip-start" data-tip="Float: wear from 0 to 1, lower looks cleaner"><span
                        class="sr-only">Float
                    </span>{{ Format::float($instance->float_value) }}</span>
            @endif
            @if ($instance->pattern_seed !== null)
                <span class="tooltip tooltip-end" data-tip="Pattern seed: where the paint pattern sits on the item"><span
                        class="sr-only">Pattern seed
                    </span>#{{ $instance->pattern_seed }}</span>
            @endif
        </div>
    </div>
@endif
