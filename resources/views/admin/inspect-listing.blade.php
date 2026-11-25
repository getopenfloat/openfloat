@extends('layouts.admin')
@section('title', 'Listing #' . $listing->id . ' | Administration')
@section('content')
    @php
        $params = ['listing' => $listing, ...$filters];
    @endphp
    <div class="flex flex-wrap items-center gap-2">
        <a class="btn btn-secondary btn-sm" href="{{ route('admin.listings', $filters) }}">Back to listings</a>
        @if ($listing->description !== '')
            <form method="POST" action="{{ route('admin.listings.redact', $params) }}">
                @csrf
                <button class="btn btn-secondary btn-sm" type="button" data-open-dialog="redact-listing">Redact
                    description</button>
                <x-confirm-dialog id="redact-listing" title="Redact listing description?" confirm="Redact description"
                    :action="route('admin.listings.redact', $params)" reason>
                    This removes the description from the listing.
                </x-confirm-dialog>
            </form>
        @endif
    </div>
    @isset($redactError)
        <x-alert type="error" class="mt-4">{{ $redactError }}</x-alert>
    @endisset
    @isset($stopError)
        <x-alert type="error" class="mt-4">{{ $stopError }}</x-alert>
    @endisset
    <section class="border-border bg-card my-6 rounded-xl border p-5">
        <h1 class="break-words text-2xl font-bold">
            {{ $listing->displayTitle() }}
        </h1>
        <p class="text-foreground-muted mt-1">#{{ $listing->id }} · {{ $listing->seller->display_name }} ·
            {{ $listing->kind->label() }} ·
            {{ ucfirst($listing->state->value) }} @if ($listing->deleted_at)
                · Deleted
            @endif
        </p>
        @if ($listing->description !== '')
            <p class="mt-4 whitespace-pre-line break-words">{{ $listing->description }}</p>
        @endif
        @if ($listing->currentPrice() !== null)
            <p class="mt-4">Price <x-credit :amount="$listing->currentPrice()" /></p>
        @endif
        @if ($listing->deadline)
            <p>Deadline {{ $listing->deadline->format('j M Y H:i T') }}</p>
        @endif
        @if ($listing->stop_reason)
            <p class="mt-4 break-words">Stop reason: {{ $listing->stop_reason }}</p>
        @endif
        @if (isset($stopError) && $listing->state === \App\Enums\ListingState::Active)
            <form class="mt-4 grid max-w-sm gap-2" method="POST"
                action="{{ route('admin.listings.stop', ['listing' => $listing, ...$filters]) }}">
                @csrf
                <x-form-field name="reason" label="Moderation reason" required />
                <button class="btn bg-destr uctive text-destructive-foreground" type="submit">Stop listing</button>
            </form>
        @endif
    </section>
    <x-admin.table-compact title="Moderation history" :columns="['Action', 'Administrator', 'Reason', 'When (UTC)']" empty="No moderation actions recorded.">
        @foreach ($listing->moderationActions as $action)
            <x-admin.table-compact.row>
                <x-admin.table-compact.cell>{{ Str::headline($action->kind->value) }}</x-admin.table-compact.cell>
                <x-admin.table-compact.cell>{{ $action->administrator->name }}</x-admin.table-compact.cell>
                <x-admin.table-compact.cell class="break-words">{{ $action->reason }}</x-admin.table-compact.cell>
                <x-admin.table-compact.cell>{{ $action->created_at->format('j M Y H:i') }}</x-admin.table-compact.cell>
            </x-admin.table-compact.row>
        @endforeach
    </x-admin.table-compact>
@endsection
