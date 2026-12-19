@props(['type' => 'info'])

@php
    $variant = match ($type) {
        'success' => 'alert-success',
        'warning' => 'alert-warning',
        'error' => 'alert-error',
        default => 'alert-info',
    };
@endphp

<div {{ $attributes->class(['alert', $variant]) }} role="{{ $type === 'error' ? 'alert' : 'status' }}">
    @if ($type === 'success')
        <x-icons.check-circle class="h-6 w-6 shrink-0" />
    @elseif ($type === 'error')
        <x-icons.x-circle class="h-6 w-6 shrink-0" />
    @elseif ($type === 'warning')
        <x-icons.warning class="h-6 w-6 shrink-0" />
    @elseif ($type === 'info')
        <x-icons.info-circle class="h-6 w-6 shrink-0" />
    @endif
    <span>{{ $slot }}</span>
</div>
