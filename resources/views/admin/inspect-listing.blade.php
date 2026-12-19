@extends('layouts.admin')
@section('title', 'Listing #' . $listing->id . ' | Administration')
@section('content')
    @php
        $params = ['listing' => $listing, ...$filters];

        $variant = $listing->snapshot->instance->variant;
        $image = $variant->image ?: $variant->item->image;
    @endphp
    <div class="flex flex-wrap items-center gap-2">
        <a class="btn btn-sm" href="{{ route('admin.listings', $filters) }}">Back to listings</a>
        @if ($listing->description !== '')
            <form method="POST" action="{{ route('admin.listings.redact', $params) }}">
                @csrf
                <button class="btn btn-sm" type="button" commandfor="redact-listing" command="show-modal">Redact
                    description</button>
                <x-confirm-dialog id="redact-listing" title="Redact listing description?" confirm="Redact description"
                    :action="route('admin.listings.redact', $params)" reason>
                    This removes the description from the listing.
                </x-confirm-dialog>
            </form>
        @endif
        @if ($listing->purchase?->rating?->comment)
            <form method="POST" action="{{ route('admin.listings.redact-rating', $params) }}">
                @csrf
                <button class="btn btn-sm" type="button" commandfor="redact-rating" command="show-modal">Redact rating
                    comment</button>
                <x-confirm-dialog id="redact-rating" title="Redact rating comment?" confirm="Redact comment"
                    :action="route('admin.listings.redact-rating', $params)" reason>
                    This removes the buyer's comment from the rating. The score stays.
                </x-confirm-dialog>
            </form>
        @endif
    </div>
    @foreach (['redact', 'redact_rating', 'stop'] as $action)
        @error($action)
            <x-alert type="error" class="mt-4">{{ $message }}</x-alert>
        @enderror
    @endforeach
    <section class="card my-6 flex items-start gap-4 p-5">
        <div class="flex flex-1 flex-col gap-6">
            <header>
                <div class="flex items-center gap-3">
                    <h1 class="min-w-0 text-2xl font-bold">
                        {{ $listing->displayTitle() }}
                    </h1>
                    <span class="hidden sm:inline-flex">
                        <x-admin.state-pill :state="$listing->state" />
                    </span>
                </div>
                <p class="text-foreground-muted mt-1 text-sm">#{{ $listing->id }} · {{ $listing->seller->display_name }} ·
                    {{ $listing->kind->label() }}
                    <span class="sm:hidden">· {{ ucfirst($listing->state->value) }}</span>
                    @if ($listing->deleted_at)
                        · Deleted
                    @endif
                </p>
            </header>

            @if ($listing->description !== '' || $listing->stop_reason)
                <div class="space-y-1 break-words text-sm">
                    @if ($listing->description !== '')
                        <p><strong>Description:</strong> {{ $listing->description }}</p>
                    @endif
                    @if ($listing->stop_reason)
                        <p><strong>Stop reason:</strong> {{ $listing->stop_reason }}</p>
                    @endif
                </div>
            @endif

            <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-sm">
                @if ($listing->currentPrice() !== null)
                    <dt class="text-foreground-muted">Price</dt>
                    <dd><x-credit :amount="$listing->currentPrice()" /></dd>
                @endif
                @if ($listing->deadline)
                    <dt class="text-foreground-muted">Deadline</dt>
                    <dd>{{ $listing->deadline->format('j M Y H:i T') }}</dd>
                @endif
                <dt class="text-foreground-muted">Created</dt>
                <dd>{{ $listing->created_at->format('j M Y H:i T') }}</dd>
                @if ($listing->updated_at && $listing->updated_at !== $listing->created_at)
                    <dt class="text-foreground-muted">Last updated</dt>
                    <dd>{{ $listing->updated_at->format('j M Y H:i T') }}</dd>
                @endif
                @if ($rating = $listing->purchase?->rating)
                    <dt class="text-foreground-muted">Rating</dt>
                    <dd class="min-w-0">
                        <span class="whitespace-nowrap">
                            <x-icons.star class="inline-block size-4 -translate-y-0.5" />
                            {{ $rating->score }}/5
                        </span>
                        @if ($rating->redacted_at)
                            | <span class="text-foreground-muted">Comment removed.</span>
                        @elseif ($rating->comment)
                            | <span class="text-foreground-muted break-words">{{ $rating->comment }}</span>
                        @endif
                    </dd>
                @endif
            </dl>

            @if ($errors->has('stop') && $listing->state === \App\Enums\ListingState::Active)
                <form class="grid max-w-sm gap-2" method="POST"
                    action="{{ route('admin.listings.stop', ['listing' => $listing, ...$filters]) }}">
                    @csrf
                    <x-form-field name="reason" label="Moderation reason" required />
                    <button class="btn btn-destructive" type="submit">Stop listing</button>
                </form>
            @endif
        </div>

        @if ($image)
            <img class="hidden h-24 w-32 shrink-0 object-contain object-right sm:block" src="{{ $image }}"
                alt="" loading="lazy">
        @endif
    </section>
    <x-admin.table-compact title="Moderation history" :columns="['Action', 'Administrator', 'Reason', 'When (UTC)']" empty="No moderation actions recorded.">
        <x-slot:colgroup>
            <colgroup>
                <col class="w-36">
                <col class="w-40">
                <col class="w-64">
                <col class="w-40">
            </colgroup>
        </x-slot:colgroup>

        @foreach ($listing->moderationActions as $action)
            <x-admin.table-compact.row>
                <x-admin.table-compact.cell>{{ Str::headline($action->kind->value) }}</x-admin.table-compact.cell>
                <x-admin.table-compact.cell>{{ $action->administrator->name }}</x-admin.table-compact.cell>
                <x-admin.table-compact.cell>{{ $action->reason }}</x-admin.table-compact.cell>
                <x-admin.table-compact.cell>{{ $action->created_at->format('j M Y H:i') }}</x-admin.table-compact.cell>
            </x-admin.table-compact.row>
        @endforeach
    </x-admin.table-compact>
@endsection
