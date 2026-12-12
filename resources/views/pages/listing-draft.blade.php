@use('App\Enums\ListingKind')
@use('Illuminate\Support\Carbon')

@extends('layouts.app')

@section('title', 'Listing draft | OpenFloat')

@section('content')
    @php
        $defaultDeadline = now()->addDays(7)->ceilMinute()->format('Y-m-d\TH:i');
        $savedDeadlineIso =
            $draft?->deadline?->toIso8601String() ??
            Carbon::parse($defaultDeadline, config('app.timezone'))->toIso8601String();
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
    <x-item-form-page :title="$draft ? 'Edit draft' : 'Create listing draft'" :instance="$instance" :snapshot="$snapshot"
        description="Drafts stay private until you publish them.">
        @error('draft')
            <x-alert type="error">{{ $message }}</x-alert>
        @enderror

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
                @if ($referencePrice !== null)
                    <p class="text-foreground-muted text-sm">Lowest similar listing: <span
                            class="text-foreground font-semibold tabular-nums">{{ number_format($referencePrice, 2) }}
                            credits</span></p>
                @endif
                <div data-auction-deadline data-deadline-iso="{{ $savedDeadlineIso }}"
                    @if (!$isAuction) hidden @endif>
                    <p class="mb-2 text-sm font-medium" id="deadline-summary" role="status">Auction duration</p>
                    <div class="mb-2 flex flex-wrap gap-2" role="group" aria-label="Quick set auction deadline">
                        @foreach ([1 => '1 hour', 24 => '1 day', 72 => '3 days', 120 => '5 days', 168 => '7 days', 240 => '10 days'] as $hours => $label)
                            <button class="btn btn-sm" type="button" data-auction-hours="{{ $hours }}">
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>
                    <x-form-field name="deadline" label="End date and time (your local time)" type="datetime-local"
                        :value="old('deadline', $savedValues['deadline'] ?? $defaultDeadline)" :disabled="!$isAuction" :required="$isAuction" class="peer"
                        aria-describedby="deadline-summary">
                        <span
                            class="bg-card pointer-events-none absolute inset-y-px left-px right-10 flex items-center rounded-l-lg px-3 peer-focus-within:hidden"
                            id="deadline-display" aria-hidden="true" hidden></span>
                    </x-form-field>
                    <input type="hidden" name="deadline_timezone" data-deadline-timezone
                        value="{{ config('app.timezone') }}">
                </div>
            </x-listing-fields>

            <div class="flex flex-wrap gap-3">
                <button class="btn btn-primary" type="submit">Save draft</button>
                @if ($draft && auth()->user()->can('publish', $draft))
                    <button class="btn" type="submit" name="action" value="publish"
                        data-confirm="Publish this listing? It will be visible on the market.">Publish listing</button>
                @endif
                <a class="btn btn-ghost" href="{{ route('inventory') }}" data-confirm-discard>Cancel</a>
            </div>
        </form>
        @if ($draft && auth()->user()->can('deleteDraft', $draft))
            <form class="border-border border-t pt-6" method="POST" action="{{ route('listing-drafts.destroy', $draft) }}"
                data-confirm="Delete this draft? This cannot be undone.">
                @csrf
                @method('DELETE')
                <button class="btn btn-destructive" type="submit">Delete draft</button>
            </form>
        @endif
    </x-item-form-page>
@endsection
