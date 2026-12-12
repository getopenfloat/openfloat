@use('App\Enums\AccountState')
@use('App\Enums\ReportState')
@use('App\Enums\ListingState')

@props(['state'])

@php
    $background = match ($state) {
        AccountState::Invited => 'bg-orange-500/25',
        AccountState::Active => 'bg-success/30',
        AccountState::Blocked => 'bg-destructive/30',
        AccountState::Closed => 'bg-secondary/50',
        ReportState::Open => 'bg-info/20',
        ReportState::Resolved => 'bg-success/30',
        ReportState::Dismissed => 'bg-secondary',
        ListingState::Draft => 'bg-orange-500/25',
        ListingState::Active => 'bg-success/30',
        ListingState::Ended => 'bg-secondary/50',
        ListingState::Stopped => 'bg-destructive/30',
    };
@endphp

<span
    class="{{ $background }} text-foreground border-foreground/10 inline-block rounded-full border px-2 py-1 text-xs font-medium">
    {{ ucfirst($state->value) }}
</span>
