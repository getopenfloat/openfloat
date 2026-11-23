<ul class="space-y-2">
    @forelse ($bids as $bid)
        <li class="flex items-center justify-between gap-4">
            <span>{{ $bid->bidder->display_name }}</span>
            <x-credit :amount="$bid->amount" />
        </li>
    @empty
        <li class="opacity-60">No bids yet.</li>
    @endforelse
</ul>
@if ($bids->hasPages())
    <div class="mt-3" data-popover-pagination>{{ $bids->links() }}</div>
@endif
