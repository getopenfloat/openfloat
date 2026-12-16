@props(['title', 'type', 'series', 'labels'])

<x-panel :title="$title" {{ $attributes->class('min-w-0') }}>
    <div class="text-foreground-muted mb-4 flex flex-wrap gap-x-5 gap-y-1 text-sm">
        @foreach ($series as $label => $values)
            <span class="flex items-center gap-2"><span
                    class="{{ $loop->first ? 'bg-primary' : 'bg-info' }} size-2.5 rounded-full"></span>{{ $label }}</span>
        @endforeach
    </div>
    @if (collect($series)->contains(fn($values) => $values->sum() > 0))
        <div class="relative h-48 sm:h-56">
            <canvas data-chart="{{ $type }}" data-series="{{ json_encode($series) }}" aria-hidden="true"></canvas>
        </div>
        <div class="sr-only">
            <table>
                <caption>{{ $title }} by day (UTC)</caption>
                <thead>
                    <tr>
                        <th scope="col">Date</th>
                        @foreach ($series as $label => $values)
                            <th scope="col">{{ $label }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach ($labels as $index => $dateLabel)
                        <tr>
                            <th scope="row">{{ $dateLabel }}</th>
                            @foreach ($series as $values)
                                <td>{{ $values[$index] }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <p class="text-foreground-muted py-12 text-center text-sm">No activity in this period.</p>
    @endif
</x-panel>
