@use('App\Support\Format')

@php($similar = $listing->similar())

@if ($similar->isNotEmpty())
    <x-panel title="Similar listings">
        <ul class="divide-border flex flex-col divide-y">
            @foreach ($similar as $other)
                @php($otherInstance = $other->snapshot->instance)
                <li class="hover:bg-foreground/5 relative -mx-2 flex items-center gap-3 rounded-lg p-2 text-sm">
                    <a class="absolute inset-0 rounded-lg" href="{{ route('listings.show', $other) }}"
                        aria-label="{{ $other->displayTitle() }}, {{ $other->current_price }} credits"></a>
                    <img class="bg-secondary/50 size-14 shrink-0 rounded-md object-contain p-1"
                        src="{{ \App\Support\Thumbnail::url($otherInstance->variant->image ?: $otherInstance->variant->item->image) }}"
                        alt="" width="56" height="56" loading="lazy">
                    <div class="min-w-0 flex-1">
                        <p class="text-foreground-muted">
                            @if ($other->isAuction())
                                Auction · ends in <x-auction-countdown :listing="$other" data-passive />
                            @else
                                Buy now
                            @endif
                        </p>
                        @if ($otherInstance->float_value !== null)
                            <p class="text-foreground-muted tabular-nums">Float
                                {{ Format::float($otherInstance->float_value) }}</p>
                        @endif
                        @if ($other->snapshot->attachments->isNotEmpty())
                            <ul class="relative mt-1 flex gap-0.5">
                                @foreach ($other->snapshot->attachments->sortBy('attachment_index') as $attachment)
                                    <x-attachment class="w-5" :attachment="$attachment" />
                                @endforeach
                            </ul>
                        @endif
                    </div>
                    <x-credit class="shrink-0 text-base font-bold" :amount="$other->current_price" />
                </li>
            @endforeach
        </ul>
    </x-panel>
@endif
