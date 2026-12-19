@php
    $seller = $listing->seller;
    $rating = $sellerRating;
@endphp

<div class="border-border flex items-start justify-between gap-4 border-t pt-4">
    <div class="flex min-w-0 items-center gap-3">
        <x-avatar class="size-12 text-lg" :user="$seller" />
        <div class="min-w-0">
            <p class="text-foreground-muted">Sold by</p>
            <a class="block truncate text-base font-semibold hover:underline"
                href="{{ route('profile.show', $seller) }}">{{ $seller->display_name }}</a>
            <p class="text-foreground-muted">Member since {{ $seller->created_at->format('M Y') }}</p>
        </div>
    </div>
    <div class="shrink-0 text-right">
        @if ($rating->total > 0)
            <p class="flex items-center justify-end gap-1 text-base font-semibold">
                <x-icons.star class="size-4" />
                {{ number_format($rating->average, 1) }}
            </p>
            <p class="text-foreground-muted">{{ $rating->total }} {{ Str::plural('rating', $rating->total) }}</p>
        @else
            <p class="text-foreground-muted">No ratings yet</p>
        @endif
    </div>
</div>

@can('report', $listing)
    <button class="text-foreground-muted hover:text-foreground self-start underline-offset-4 hover:underline" type="button"
        commandfor="report-listing" command="show-modal">Report this listing</button>
@endcan
