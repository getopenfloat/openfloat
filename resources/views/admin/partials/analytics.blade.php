@use('App\Support\Format')

<div class="grid gap-5 lg:grid-cols-3" data-dashboard-charts data-labels="{{ json_encode($charts['labels']) }}">
    <x-admin.trend-chart title="Marketplace activity" type="line" :series="$charts['market']" :labels="$charts['labels']"
        class="lg:col-span-2" />

    <x-panel title="Listing distribution" description="Active listings now" class="grid grid-rows-[auto_auto_1fr]">
        @if ($activeListings)
            <div class="flex h-full flex-col justify-between gap-4">
                <div class="relative mx-auto size-36">
                    <canvas data-chart="doughnut" data-series="{{ json_encode($distribution) }}"
                        aria-hidden="true"></canvas>
                    <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center">
                        <span class="text-xl font-semibold">{{ number_format($activeListings) }}</span>
                        <span class="text-foreground-muted text-xs">Total</span>
                    </div>
                </div>
                <dl class="space-y-3 text-sm">
                    @foreach ($distribution as $label => $count)
                        <div class="flex flex-wrap justify-between gap-1">
                            <dt class="text-foreground-muted flex items-center gap-2"><span
                                    class="{{ $loop->first ? 'bg-primary' : 'bg-info' }} size-2.5 rounded-full"></span>{{ $label }}
                            </dt>
                            <dd class="flex gap-2 font-semibold tabular-nums">{{ number_format($count) }}
                                <span
                                    class="text-foreground-muted w-10 text-right font-normal">{{ Format::percentage((100 * $count) / $activeListings) }}</span>
                            </dd>
                        </div>
                    @endforeach
                </dl>
            </div>
        @else
            <p class="text-foreground-muted text-sm">No active listings.</p>
        @endif
    </x-panel>

    <x-admin.trend-chart title="Moderation workload" type="bar" :series="$charts['reports']" :labels="$charts['labels']"
        class="lg:col-span-3" />
</div>
