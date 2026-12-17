@if ($topBids->isNotEmpty())
    <x-panel title="Bid history ({{ $listing->bids_count }})">
        <ol class="divide-border divide-y text-sm">
            @foreach ($topBids as $bid)
                <li class="flex items-center justify-between gap-4 py-2">
                    <span class="flex min-w-0 flex-col">
                        <a class="truncate font-medium hover:underline"
                            href="{{ route('profile.show', $bid->bidder) }}">{{ $bid->bidder->display_name }}</a>
                        <time class="text-foreground-muted text-xs" data-local-time
                            datetime="{{ $bid->placed_at->toIso8601String() }}">{{ $bid->placed_at->format('d M Y, H:i') }}</time>
                    </span>
                    <x-credit class="font-semibold" :amount="$bid->amount" />
                </li>
            @endforeach
        </ol>
    </x-panel>
@endif
