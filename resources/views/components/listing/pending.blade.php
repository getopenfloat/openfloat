@props(['listing'])

<p class="text-foreground-muted text-sm" data-listing-status @if (!$listing->isPending()) hidden @endif>
    Auction ended. Confirming the result…
</p>
