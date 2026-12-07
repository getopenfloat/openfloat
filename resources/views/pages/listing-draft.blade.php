@use('App\Enums\ListingKind')

@extends('layouts.app')

@section('title', 'Listing draft | OpenFloat')

@section('content')
    @php
        $defaultDeadline = now()->addDays(7)->ceilMinute()->format('Y-m-d\TH:i');
        $savedValues = [
            'kind' => $draft?->kind->value ?? ListingKind::Auction->value,
            'title' => $draft?->title,
            'price' => $draft?->price,
            'deadline' => $draft ? $draft->deadline?->format('Y-m-d\TH:i') : $defaultDeadline,
            'description' => $draft?->description,
        ];
        $selectedKind = old('kind', $savedValues['kind']);
        $isAuction = $selectedKind !== ListingKind::FixedPrice->value;
    @endphp
    <h1 class="mb-3 text-3xl font-bold">{{ $draft ? 'Edit draft' : 'Create listing draft' }}</h1>
    <p class="text-foreground/60 mb-8">A title and price are required. Auctions also need a future deadline. Saving keeps
        your listing as a private draft. Review the item and details before publishing it to the market.
    </p>

    @error('draft')
        <x-alert type="error" class="mb-6">{{ $message }}</x-alert>
    @enderror

    <div class="grid items-start gap-8 md:grid-cols-2">
        <section class="mx-auto w-full max-w-sm" aria-label="Selected item">
            <x-item-display :instance="$instance" :snapshot="$snapshot" />
        </section>

        <div class="flex flex-col gap-6">
            <form class="flex flex-col gap-6" method="POST" data-listing-draft data-unsaved-form
                data-saved-values="{{ json_encode($savedValues) }}"
                action="{{ $draft ? route('listing-drafts.update', $draft) : route('listing-drafts.store', $instance) }}">
                @csrf
                @if ($draft)
                    @method('PATCH')
                @endif

                <div class="flex flex-col gap-2">
                    <label class="text-sm font-medium" for="kind">Listing type</label>
                    <select @class(['input', 'border-destructive' => $errors->has('kind')]) name="kind" id="kind" required>
                        @foreach (ListingKind::cases() as $kind)
                            <option value="{{ $kind->value }}" @selected($selectedKind === $kind->value)>{{ $kind->label() }}</option>
                        @endforeach
                    </select>
                    @error('kind')
                        <x-alert type="error">{{ $message }}</x-alert>
                    @enderror
                </div>

                <x-listing-fields :listing="$draft" :is-auction="$isAuction">
                    <div class="text-foreground/60 text-sm">
                        @if ($referencePrice !== null)
                            <p>Approx. price: <span
                                    class="text-foreground font-semibold tabular-nums">{{ number_format($referencePrice, 2) }}
                                    credits</span></p>
                        @else
                            <p>No reference price available.</p>
                        @endif
                        <p class="mt-1 text-xs">Based on the lowest active fixed-price listing for the same variant and wear
                            grade.
                            Exact float, pattern, and attachments can affect value.</p>
                    </div>
                    <div data-auction-deadline @if (!$isAuction) hidden @endif>
                        <p class="mb-2 text-sm font-medium" id="deadline-summary" aria-live="polite">Auction duration</p>
                        <div class="mb-2 flex flex-wrap gap-2" role="group" aria-label="Quick set auction deadline">
                            @foreach ([1 => '1 hour', 24 => '1 day', 72 => '3 days', 120 => '5 days', 168 => '7 days', 240 => '10 days'] as $hours => $label)
                                <button class="btn btn-sm" type="button" data-auction-hours="{{ $hours }}">
                                    {{ $label }}
                                </button>
                            @endforeach
                        </div>
                        <x-form-field name="deadline" label="End date and time ({{ config('app.timezone') }})"
                            type="datetime-local" :value="old('deadline', $savedValues['deadline'] ?? $defaultDeadline)" :disabled="!$isAuction" :required="$isAuction" class="peer"
                            aria-describedby="deadline-summary">
                            <span
                                class="bg-card pointer-events-none absolute inset-y-px left-px right-10 flex items-center rounded-l-lg px-3 peer-focus-within:hidden"
                                id="deadline-display" aria-hidden="true" hidden></span>
                        </x-form-field>
                    </div>
                </x-listing-fields>

                <div class="flex flex-wrap gap-3">
                    <button class="btn btn-primary" type="submit">Save draft</button>
                    @if ($draft && auth()->user()->can('publish', $draft))
                        <button class="btn" type="submit" name="action" value="publish"
                            data-confirm="Publish this listing? It will be visible on the market.">Publish listing</button>
                    @endif
                    <a class="btn" href="{{ route('inventory') }}" data-confirm-discard>Back to inventory</a>
                </div>
            </form>
            @if ($draft && auth()->user()->can('deleteDraft', $draft))
                <form method="POST" action="{{ route('listing-drafts.destroy', $draft) }}"
                    data-confirm="Delete this draft? This cannot be undone.">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-destructive" type="submit">Delete draft</button>
                </form>
            @endif
        </div>
    </div>
@endsection
