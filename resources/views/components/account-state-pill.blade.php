@use('App\Enums\AccountState')

@props(['state'])

@php
    $background = match ($state) {
        AccountState::Active => 'bg-success/30',
        AccountState::Blocked => 'bg-destructive/30',
        AccountState::Closed => 'bg-secondary/50',
    };
@endphp

<span class="{{ $background }} text-foreground inline-block rounded-full px-2 py-1 text-xs font-medium">
    {{ ucfirst($state->value) }}
</span>
