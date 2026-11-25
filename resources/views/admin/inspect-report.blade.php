@use('App\Enums\ListingState')
@use('App\Enums\ReportState')

@extends('layouts.admin')
@section('title', 'Report #' . $report->id . ' | Administration')

@section('content')
    <a class="btn btn-secondary btn-sm" href="{{ route('admin.reports', $listParams) }}">Back to reports</a>

    @isset($reviewError)
        <x-alert type="error" class="mt-4">{{ $reviewError }}</x-alert>
    @endisset

    <section class="border-border bg-card mt-6 rounded-xl border p-5" aria-labelledby="report-heading">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-3">
                <h1 id="report-heading" class="text-2xl font-bold">Report #{{ $report->id }}</h1>
                <x-admin.state-pill :state="$report->state" />
            </div>
            @if ($report->state === ReportState::Open)
                <div class="flex items-center gap-2">
                    <x-admin.report-review-actions :$report :$listParams />
                </div>
            @endif
        </div>

        <dl class="mt-6 grid gap-4 sm:grid-cols-3">
            <div>
                <dt class="text-foreground-muted text-sm">Listing</dt>
                <dd class="mt-1">
                    @php($listing = $report->listing)
                    <div class="min-w-0 break-words">
                        <div class="font-medium">
                            {{ $listing->displayTitle() }}
                        </div>
                        @if ($listing->state !== ListingState::Draft && !$listing->deleted_at)
                            <a class="text-primary underline" href="{{ route('listings.show', $listing) }}"
                                aria-label="View public listing {{ $listing->id }}">#{{ $listing->id }}</a>
                        @else
                            <a class="text-primary underline" href="{{ route('admin.listings.show', $listing) }}"
                                aria-label="Inspect listing {{ $listing->id }}">#{{ $listing->id }}</a>
                        @endif
                    </div>
                </dd>
            </div>
            <div>
                <dt class="text-foreground-muted text-sm">Reporter</dt>
                <dd class="mt-1 break-words">{{ $report->reporter->display_name }}</dd>
            </div>
            <div>
                <dt class="text-foreground-muted text-sm">Reported</dt>
                <dd class="mt-1">
                    <time
                        datetime="{{ $report->created_at->toIso8601String() }}">{{ $report->created_at->format('j M Y H:i T') }}</time>
                </dd>
            </div>
            <div class="sm:col-span-3">
                <dt class="font-semibold">Reason</dt>
                <dd class="mt-1 whitespace-pre-wrap break-words">{{ $report->reason }}</dd>
            </div>
            @if ($report->state !== ReportState::Open)
                @if ($report->reviewer)
                    <div>
                        <dt class="text-foreground-muted text-sm">Reviewed by</dt>
                        <dd class="mt-1 break-words">{{ $report->reviewer->name }}</dd>
                    </div>
                @endif
                @if ($report->reviewed_at)
                    <div>
                        <dt class="text-foreground-muted text-sm">Reviewed</dt>
                        <dd class="mt-1">
                            <time
                                datetime="{{ $report->reviewed_at->toIso8601String() }}">{{ $report->reviewed_at->format('j M Y H:i T') }}</time>
                        </dd>
                    </div>
                @endif
                @if ($report->decision_reason !== null)
                    <div class="sm:col-span-3">
                        <dt class="font-semibold">
                            {{ $report->state === ReportState::Resolved ? 'Resolution reason' : 'Dismissal reason' }}
                        </dt>
                        <dd class="mt-1 whitespace-pre-wrap break-words">{{ $report->decision_reason }}</dd>
                    </div>
                @endif
            @endif
        </dl>
    </section>
@endsection
