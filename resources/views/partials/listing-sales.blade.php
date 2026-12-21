@use('App\Support\Format')

@php
    $points = $sales
        ->reverse()
        ->map(fn($sale) => ['t' => $sale->created_at->toIso8601String(), 'price' => (float) $sale->amount])
        ->values();
    $hasFloat = $sales->contains(fn($sale) => $sale->listing->snapshot->instance->float_value !== null);
@endphp

@if ($sales->isNotEmpty())
    <x-panel title="Sales of this edition">
        @if ($points->count() > 1)
            <div class="relative mb-4 aspect-[3/2] overflow-hidden sm:aspect-[5/2]">
                <canvas class="absolute inset-0" data-price-chart data-points='@json($points)' role="img"
                    aria-label="Sale price of this edition over time"></canvas>
            </div>
        @endif
        <div class="max-h-72 overflow-y-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-card text-foreground-muted sticky top-0 text-xs">
                    <tr>
                        <th class="pb-2 font-medium" scope="col">Sold</th>
                        <th class="pb-2 font-medium" scope="col">Price</th>
                        @if ($hasFloat)
                            <th class="pb-2 text-right font-medium" scope="col">Float</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-border divide-y">
                    @foreach ($sales as $sale)
                        <tr>
                            <td class="py-2">
                                <a class="decoration-foreground-muted hover:decoration-foreground underline underline-offset-2"
                                    href="{{ route('listings.show', $sale->listing) }}"
                                    data-local-title="{{ $sale->created_at->toIso8601String() }}"
                                    title="{{ $sale->created_at->format('d M Y, H:i') }}"><span class="sr-only">Sale
                                        listing, sold </span>{{ $sale->created_at->diffForHumans() }}<span
                                        class="sr-only"> for {{ $sale->amount }} credits</span></a>
                            </td>
                            <td class="py-2 font-semibold"><x-credit :amount="$sale->amount" /></td>
                            @if ($hasFloat)
                                @php($saleFloat = $sale->listing->snapshot->instance->float_value)
                                <td class="py-2 text-right tabular-nums">
                                    {{ $saleFloat !== null ? Format::float($saleFloat) : 'N/A' }}</td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-panel>
@endif
