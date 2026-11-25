@use('App\Enums\ReportState')

@props(['report', 'listParams' => []])

@php
    $action = route('admin.reports.review', ['report' => $report, ...$listParams]);
    $decisions = [
        [ReportState::Dismissed, 'Dismiss', 'Dismiss this report because it does not warrant a resolution.'],
        [ReportState::Resolved, 'Resolve', 'Resolve this report and record your moderation reason.'],
    ];
@endphp

@foreach ($decisions as [$decision, $label, $description])
    @if ($report->state === ReportState::Open)
        @php($dialogId = $decision->value . '-report-' . $report->id)
        <form method="POST" action="{{ $action }}">
            @csrf
            <input type="hidden" name="decision" value="{{ $decision->value }}">
            <button type="button" @class([
                'btn btn-sm',
                'btn-secondary' => $decision === ReportState::Dismissed,
                'bg-destructive text-destructive-foreground hover:bg-destructive/90' =>
                    $decision === ReportState::Resolved,
            ]) data-open-dialog="{{ $dialogId }}"
                aria-label="{{ $label }} report {{ $report->id }}">{{ $label }}</button>
            <x-confirm-dialog :id="$dialogId" :title="$label . ' report #' . $report->id . '?'" :confirm="$label" :action="$action" reason>
                {{ $description }}
            </x-confirm-dialog>
        </form>
    @else
        <button class="btn btn-secondary btn-sm" type="button" disabled>{{ $label }}</button>
    @endif
@endforeach
