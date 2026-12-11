@canany(['update', 'withdraw'], $listing)
    <div class="flex gap-2">
        @can('update', $listing)
            <a class="btn btn-secondary flex-1" href="{{ route('listings.edit', $listing) }}">Edit</a>
        @endcan
        @can('withdraw', $listing)
            <form class="flex-1" method="POST" action="{{ route('listings.withdraw', $listing) }}"
                data-confirm="Withdraw this listing? The item stays in your inventory.">
                @csrf
                @method('DELETE')
                <button class="btn btn-destructive w-full" type="submit">Withdraw</button>
            </form>
        @endcan
    </div>
@endcanany

{{-- Not on your own listings: alerts never match them. The dialog is in pages/listing.blade.php. --}}
@if (auth()->user()?->isActive() && $listing->snapshot->instance->user_id !== auth()->id())
    <button class="btn btn-secondary" type="button" data-open-dialog="price-alert">
        <x-icons.bell class="size-4" />Notify me when it's cheaper</button>
@endif

@can('report', $listing)
    <button class="btn btn-destructive" type="button" data-open-dialog="report-listing">Report listing</button>
@endcan

@php($similar = $listing->similar())
@if ($similar->isNotEmpty())
    <x-panel title="Similar listings">
        <ul class="flex flex-col gap-2">
            @foreach ($similar as $other)
                @php($otherInstance = $other->snapshot->instance)
                <li class="hover:bg-foreground/5 relative flex items-center gap-3 rounded-lg p-2 text-sm">
                    <a class="absolute inset-0 rounded-lg" href="{{ route('listings.show', $other) }}"
                        aria-label="{{ $other->displayTitle() }}, {{ $other->current_price }} credits"></a>
                    <img class="size-14 shrink-0 object-contain"
                        src="{{ $otherInstance->variant->image ?: $otherInstance->variant->item->image }}"
                        alt="" width="56" height="56" loading="lazy">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center justify-between gap-x-2 gap-y-1">
                            <p class="font-bold"><x-credit :amount="$other->current_price" /></p>
                            @if ($other->snapshot->attachments->isNotEmpty())
                                <ul class="relative flex gap-0.5">
                                    @foreach ($other->snapshot->attachments->sortBy('attachment_index') as $attachment)
                                        <x-attachment class="w-5" :attachment="$attachment" />
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                        <p class="text-foreground-muted text-xs">
                            @if ($other->isAuction())
                                Ends <x-auction-countdown :listing="$other" data-passive />
                            @else
                                Buy now
                            @endif
                        </p>
                        @if ($otherInstance->float_value !== null)
                            <p class="text-foreground-muted truncate text-xs tabular-nums">Float
                                {{ $otherInstance->float_value }}</p>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    </x-panel>
@endif
