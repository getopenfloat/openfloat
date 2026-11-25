@use('App\Enums\ListingState')

<x-admin.table-extended title="Reports" :paginator="$reports" :columns="['Listing Name', 'Reason', 'Reporter', 'Reported', 'State', 'Actions']" empty="No reports found.">
    @foreach ($reports as $report)
        <x-admin.table-compact.row>
            <x-admin.table-compact.cell class="min-w-40">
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
            </x-admin.table-compact.cell>
            <x-admin.table-compact.cell>
                <p class="wrap-anywhere line-clamp-2 min-w-36">{{ $report->reason }}</p>
            </x-admin.table-compact.cell>
            <x-admin.table-compact.cell
                class="break-words">{{ $report->reporter->display_name }}</x-admin.table-compact.cell>
            <x-admin.table-compact.cell nowrap>
                <time datetime="{{ $report->created_at->toIso8601String() }}"
                    title="{{ $report->created_at->format('j M Y H:i T') }}">{{ $report->created_at->diffForHumans() }}</time>
            </x-admin.table-compact.cell>
            <x-admin.table-compact.cell>
                <x-admin.state-pill :state="$report->state" />
            </x-admin.table-compact.cell>
            <x-admin.table-compact.cell>
                <div class="flex items-center justify-end gap-2">
                    <a class="btn btn-secondary btn-sm"
                        href="{{ route('admin.reports.show', ['report' => $report, ...$listParams]) }}"
                        aria-label="Inspect report {{ $report->id }}">Inspect</a>
                    <x-admin.report-review-actions :$report :$listParams />
                </div>
            </x-admin.table-compact.cell>
        </x-admin.table-compact.row>
    @endforeach
</x-admin.table-extended>
