@use('App\Enums\ReportState')

<div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1.8fr)_minmax(0,1fr)]">
    <x-admin.table-compact class="dashboard-reports" title="Pending reports" :columns="['Listing', 'Reason', 'Waiting', 'Action']"
        empty="No reports are awaiting review.">
        <x-slot:description>{{ $pendingReportsCount }} open</x-slot:description>
        <x-slot:action>
            <a class="text-primary text-sm font-semibold hover:underline"
                href="{{ route('admin.reports', ['state' => ReportState::Open]) }}">View all</a>
        </x-slot:action>
        @foreach ($pendingReports as $report)
            <x-admin.table-compact.row class="relative">
                <x-admin.table-compact.cell
                    class="wrap-anywhere font-semibold">{{ $report->listing->displayTitle() }}</x-admin.table-compact.cell>
                <x-admin.table-compact.cell class="text-foreground-muted">
                    <span class="wrap-anywhere line-clamp-2">{{ $report->reason }}</span>
                </x-admin.table-compact.cell>
                <x-admin.table-compact.cell nowrap>
                    <time datetime="{{ $report->created_at->toIso8601String() }}"
                        title="{{ $report->created_at->format('j M Y H:i T') }}">{{ $report->created_at->diffForHumans(['syntax' => \Carbon\CarbonInterface::DIFF_ABSOLUTE]) }}</time>
                </x-admin.table-compact.cell>
                <x-admin.table-compact.cell>
                    <a class="btn btn-sm after:absolute after:inset-0" href="{{ route('admin.reports.show', $report) }}"
                        aria-label="Inspect report {{ $report->id }}">Inspect</a>
                </x-admin.table-compact.cell>
            </x-admin.table-compact.row>
        @endforeach
    </x-admin.table-compact>

    <x-panel title="Recent activity" class="min-w-0">
        <ol class="timeline timeline-vertical timeline-compact [--color-base-300:var(--border)] [&_hr]:w-0.5">
            @forelse ($recentActions as $action)
                <li>
                    @unless ($loop->first)
                        <hr aria-hidden="true" />
                    @endunless
                    <div class="timeline-middle">
                        <span class="{{ $action->kind->color() }} block size-3 rounded-full"></span>
                    </div>
                    <div class="timeline-end m-0 w-full py-3 pl-4 text-sm">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold">{{ Str::headline($action->kind->value) }}</span>
                            <time class="text-foreground-muted shrink-0 text-xs"
                                datetime="{{ $action->created_at->toIso8601String() }}"
                                title="{{ $action->created_at->format('j M Y H:i T') }}">{{ $action->created_at->shortRelativeDiffForHumans() }}</time>
                        </div>
                        <p class="text-foreground-muted wrap-anywhere mt-1">
                            {{ $action->user?->display_name ?? $action->listing?->title }} ·
                            {{ $action->administrator->name }}</p>
                    </div>
                    @unless ($loop->last)
                        <hr aria-hidden="true" />
                    @endunless
                </li>
            @empty
                <li class="text-foreground-muted text-sm">No moderation activity yet.</li>
            @endforelse
        </ol>
    </x-panel>
</div>
