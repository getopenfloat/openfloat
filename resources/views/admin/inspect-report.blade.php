@use('App\Enums\ListingState')
@use('App\Enums\ReportState')

@extends('layouts.admin')
@section('title', 'Report #' . $report->id . ' | Administration')

@section('content')
    @php
        $listing = $report->listing;
        $variant = $listing->snapshot->instance->variant;
        $image = $variant->image ?: $variant->item->image;
    @endphp
    <div class="flex flex-wrap items-center gap-2">
        <a class="btn btn-secondary btn-sm" href="{{ route('admin.reports', $listParams) }}">Back to reports</a>
        @if ($report->state === ReportState::Open)
            <x-admin.report-review-actions :$report :$listParams />
        @endif
    </div>

    @error('review')
        <x-alert type="error" class="mt-4">{{ $message }}</x-alert>
    @enderror

    <section class="border-border bg-card my-6 flex items-start gap-4 rounded-xl border p-5">
        <div class="flex min-w-0 flex-1 flex-col gap-6">
            <header>
                <div class="flex items-center gap-3">
                    <h1 id="report-heading" class="text-2xl font-bold">Report #{{ $report->id }}</h1>
                    <span class="hidden sm:inline-flex">
                        <x-admin.state-pill :state="$report->state" />
                    </span>
                </div>
                <p class="text-foreground-muted mt-1 break-words text-sm">
                    {{ $listing->displayTitle() }}

                    <span class="sm:hidden">· {{ ucfirst($report->state->value) }}</span>
                </p>
                @if ($listing->state !== ListingState::Draft && !$listing->deleted_at)
                    <a class="text-primary text-sm underline" href="{{ route('listings.show', $listing) }}"
                        aria-label="View public listing {{ $listing->id }}"> Public view </a>
                @endif
                <span class="text-foreground-muted text-sm">·</span>
                <a class="text-primary text-sm underline" href="{{ route('admin.listings.show', $listing) }}"
                    aria-label="Inspect listing {{ $listing->id }}"> Inspect </a>
            </header>

            <div class="space-y-1 break-words text-sm">
                <p class="whitespace-pre-line"><strong>Reason:</strong> {{ $report->reason }}</p>
                @if ($report->state !== ReportState::Open && $report->decision_reason !== null)
                    <p class="whitespace-pre-line">
                        <strong>{{ $report->state === ReportState::Resolved ? 'Resolution reason:' : 'Dismissal reason:' }}</strong>
                        {{ $report->decision_reason }}
                    </p>
                @endif
            </div>

            <dl class="grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-sm">
                <dt class="text-foreground-muted">Reporter</dt>
                <dd class="min-w-0 break-words">{{ $report->reporter->display_name }}</dd>
                <dt class="text-foreground-muted">Reported</dt>
                <dd>
                    <time
                        datetime="{{ $report->created_at->toIso8601String() }}">{{ $report->created_at->format('j M Y H:i T') }}</time>
                </dd>
                @if ($report->state !== ReportState::Open && $report->reviewer)
                    <dt class="text-foreground-muted">Reviewed by</dt>
                    <dd class="min-w-0 break-words">{{ $report->reviewer->name }}</dd>
                @endif
                @if ($report->state !== ReportState::Open && $report->reviewed_at)
                    <dt class="text-foreground-muted">Reviewed</dt>
                    <dd>
                        <time
                            datetime="{{ $report->reviewed_at->toIso8601String() }}">{{ $report->reviewed_at->format('j M Y H:i T') }}</time>
                    </dd>
                @endif
            </dl>
        </div>

        @if ($image)
            <img class="hidden h-24 w-32 shrink-0 object-contain object-right sm:block" src="{{ $image }}"
                alt="" loading="lazy">
        @endif
    </section>
@endsection
