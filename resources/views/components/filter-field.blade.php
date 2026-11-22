@props(['for', 'label'])

<div {{ $attributes->class('filter-field') }}>
    <label for="{{ $for }}">{{ $label }}</label>
    {{ $slot }}
</div>
