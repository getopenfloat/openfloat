@use('App\Enums\AccountState')
@use('App\Enums\ReportState')

@props(['state'])

@php
    $background = match ($state) {
        AccountState::Invited => 'bg-orange-500/25',
        AccountState::Active => 'bg-success/30',
        AccountState::Blocked => 'bg-destructive/30',
        AccountState::Closed => 'bg-secondary/50',
        ReportState::Open => 'bg-info/20',
        ReportState::Resolved => 'bg-success/25',
        ReportState::Dismissed => 'bg-secondary',
    };
@endphp

<span class="{{ $background }} text-foreground inline-block rounded-full px-2 py-1 text-xs font-medium">
    {{ ucfirst($state->value) }}
</span>
