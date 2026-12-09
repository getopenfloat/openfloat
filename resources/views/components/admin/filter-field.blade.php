@props(['id', 'label', 'type' => 'search'])

<div class="filter-field">
    <label for="{{ $id }}">{{ $label }}</label>
    @if ($type === 'select')
        <select id="{{ $id }}" {{ $attributes->class('input admin-select') }}>
            {{ $slot }}
        </select>
    @else
        <input id="{{ $id }}" type="{{ $type }}" {{ $attributes->class('input') }}>
    @endif
</div>
