@use('App\Enums\ListingKind')
@use('App\Enums\AccountState')
@use('App\Enums\ListingState')
@use('Illuminate\Support\Str')

@props(['instance'])

@php
    $snapshot = $instance->currentSnapshot;
    $listing = $instance->activeListing ?? ($instance->latestDraft ?? $instance->listings->first());
@endphp

<x-item-display :instance="$instance" :snapshot="$snapshot" class="flex flex-col">
    <x-slot:actions>
        <div class="flex flex-1 flex-col gap-2">
            <div class="flex flex-wrap items-center gap-2 text-sm">
                <span
                    class="{{ $listing?->state === ListingState::Active ? 'bg-primary/15 text-primary' : 'bg-background' }} rounded-full px-3 py-1 font-medium">
                    {{ $listing ? Str::headline($listing->state->value) : 'Not listed' }}
                </span>
                @if ($listing)
                    <span class="text-foreground/60">{{ $listing->kind->label() }}</span>
                @endif
            </div>
            @if ($listing?->price !== null)
                <p class="mt-2 text-sm">
                    <span
                        class="text-foreground/60">{{ $listing->kind === ListingKind::Auction ? 'Starting bid:' : 'Price:' }}</span>
                    <span class="font-semibold tabular-nums">{{ $listing->price }} credits</span>
                </p>
            @endif
        </div>
    </x-slot:actions>

    @if ($snapshot?->custom_name || $snapshot?->counter !== null)
        <dl class="space-y-1 text-sm">
            @if ($snapshot?->custom_name)
                <div class="flex justify-between gap-3">
                    <dt class="text-foreground/60">Name tag</dt>
                    <dd class="min-w-0 break-words">{{ $snapshot->custom_name }}</dd>
                </div>
            @endif
            @if ($snapshot?->counter !== null)
                <div class="flex justify-between gap-3">
                    <dt class="text-foreground/60">Counter</dt>
                    <dd>{{ $snapshot->counter }}</dd>
                </div>
            @endif
        </dl>
    @endif

    @if (
        $listing?->state === ListingState::Active &&
            $listing->kind === ListingKind::Auction &&
            $listing->deadline->isPast())
        <p class="text-foreground/60 mt-2 text-xs">Bidding has closed; awaiting settlement.</p>
    @endif

    @if ($listing?->state === ListingState::Active)
        <a class="btn btn-primary btn-sm" href="{{ route('listings.show', $listing) }}">View listing</a>
    @elseif (auth()->user()->state === AccountState::Active)
        @if ($instance->latestDraft)
            <a class="btn btn-primary btn-sm" href="{{ route('listing-drafts.edit', $instance->latestDraft) }}">Edit
                draft</a>
        @elseif ($snapshot)
            <a class="btn btn-primary btn-sm" href="{{ route('listing-drafts.create', $instance) }}">Create draft</a>
        @endif
    @endif
</x-item-display>
