@php
    $trades = $listing->snapshot->instance->trades();
@endphp

<x-panel title="Item history ({{ $trades->count() }})">
    <p class="text-foreground-muted mb-3 text-xs">Every sale of this exact item on OpenFloat, newest first.</p>
    <ol class="divide-border divide-y text-sm" data-item-history>
        @forelse ($trades as $trade)
            <li class="flex items-center justify-between gap-4 py-2">
                <span class="flex min-w-0 flex-col">
                    <span class="truncate">
                        <a class="font-medium hover:underline"
                            href="{{ route('profile.show', $trade->listing->seller) }}">{{ $trade->listing->seller->display_name }}</a>
                        <span class="text-foreground-muted" aria-label="sold to">&rarr;</span>
                        <a class="font-medium hover:underline"
                            href="{{ route('profile.show', $trade->buyer) }}">{{ $trade->buyer->display_name }}</a>
                    </span>
                    <span class="text-foreground-muted text-xs">
                        <time
                            datetime="{{ $trade->created_at->toIso8601String() }}">{{ $trade->created_at->format('d M Y, H:i') }}</time>
                        @if ($trade->listing_id === $listing->id)
                            &middot; this listing
                        @else
                            &middot; <a class="hover:underline"
                                href="{{ route('listings.show', $trade->listing) }}">view
                                listing</a>
                        @endif
                    </span>
                </span>
                <x-credit class="shrink-0 font-semibold" :amount="$trade->amount" />
            </li>
        @empty
            <li class="text-foreground-muted py-2">Nobody has bought this item on OpenFloat yet.</li>
        @endforelse
    </ol>
</x-panel>
