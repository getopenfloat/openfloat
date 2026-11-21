@php
    $events = auth()->user()->events()
        ->with(['listing.snapshot', 'listing.purchase.buyer', 'purchase.buyer', 'purchase.listing.snapshot'])
        // Withdrawing an auction stops it and then deletes it; only show the "deleted" one.
        ->where(fn($query) => $query->where('event.kind', '!=', 'stopped')->orWhereHas('listing', fn($listing) => $listing->whereNull('deleted_at')))
        ->orderByDesc('event.id')
        ->limit(8)
        ->get();
    $unreadCount = auth()->user()->notifications()->whereNull('read_at')->count();
    $snoozedUntil = auth()->user()->notificationSettings?->snoozed_until;
    $snoozed = $snoozedUntil?->isFuture() ?? false;
    // "Until I turn them back on" is stored as a date far in the future.
    $turnedOff = $snoozed && $snoozedUntil->isAfter(now()->addYear());
@endphp

<div class="relative" data-dropdown data-notifications data-read-url="{{ route('notifications.read') }}"
    data-csrf="{{ csrf_token() }}" @if ($unreadCount) data-has-unread @endif>
    <button class="btn btn-ghost btn-sm btn-square" type="button" data-dropdown-trigger
        aria-label="Notifications{{ $snoozed ? ', snoozed' : ($unreadCount ? ', ' . $unreadCount . ' unread' : '') }}" aria-expanded="false"
        aria-controls="notifications-panel">
        <span class="relative shrink-0" aria-hidden="true">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"
                stroke-linecap="round" stroke-linejoin="round">
                @if ($snoozed)
                    <path d="M8.7 3A6 6 0 0 1 18 8c0 2.2.2 3.8.6 5" />
                    <path d="M17 17H3c0-2 3-2 3-9 0-.6.1-1.2.3-1.7" />
                    <path d="m2 2 20 20" />
                @else
                    <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9" />
                @endif
                <path d="M10 21h4" />
            </svg>
            {{-- No dot while snoozed: the notifications wait until the snooze ends. --}}
            @if ($unreadCount && !$snoozed)
                <span class="bg-primary absolute -right-0.5 -top-0.5 size-2 rounded-full" data-unread-dot></span>
            @endif
        </span>
        <span class="md:hidden">Notifications</span>
    </button>
    <div class="w-full pt-2 md:absolute md:right-0 md:top-full md:z-50 md:w-72 md:max-w-[calc(100vw-3rem)]"
        id="notifications-panel" data-dropdown-panel hidden role="region" aria-labelledby="notifications-heading"
        tabindex="0">
        <div class="border-border bg-card overflow-hidden rounded-lg border shadow-lg">
            <h2 class="border-border border-b px-4 py-3 text-sm font-semibold" id="notifications-heading">Notifications
            </h2>
            <ul class="divide-border max-h-80 divide-y overflow-y-auto">
                @forelse ($events as $event)
                    @php($listingId = $event->listing_id ?? $event->purchase?->listing_id)
                    <li class="relative px-4 py-3 hover:bg-foreground/5">
                        @if ($listingId)
                            {{-- Stretched over the whole item, so the summary and time are clickable. --}}
                            <a class="absolute inset-0" href="{{ route('listings.show', $listingId) }}"
                                aria-label="{{ $event->message(auth()->user()) }}"></a>
                        @endif
                        <p class="{{ $event->pivot->read_at ? 'text-foreground/60' : 'font-medium' }} text-sm">
                            {{ $event->message(auth()->user()) }}</p>
                        <time class="text-foreground/60 mt-1 block text-xs"
                            datetime="{{ $event->created_at->toIso8601String() }}">{{ $event->created_at->diffForHumans() }}</time>
                        @unless ($event->pivot->read_at)
                            <span class="sr-only">Unread</span>
                        @endunless
                    </li>
                @empty
                    <li class="text-foreground/60 px-4 py-6 text-sm">No notifications yet.</li>
                @endforelse
            </ul>
            <div class="border-border flex flex-wrap items-center gap-1 border-t px-4 py-2 text-xs">
                @if ($snoozed)
                    <span class="text-foreground/60 mr-auto">
                        @if ($turnedOff)
                            Notifications are off
                        @else
                            Snoozed until
                            {{ $snoozedUntil->isToday() ? $snoozedUntil->format('H:i') : $snoozedUntil->format('M j, H:i') }}
                        @endif
                    </span>
                    <form method="POST" action="{{ route('notifications.snooze') }}">
                        @csrf
                        <button class="btn btn-ghost btn-xs" name="hours" value="0"
                            type="submit">{{ $turnedOff ? 'Turn on' : 'Resume' }}</button>
                    </form>
                @else
                    <span class="text-foreground/60 mr-auto">Snooze for</span>
                    <form class="flex gap-1" method="POST" action="{{ route('notifications.snooze') }}">
                        @csrf
                        @foreach ([1, 8, 24] as $hours)
                            <button class="btn btn-ghost btn-xs" name="hours" value="{{ $hours }}"
                                type="submit">{{ $hours }}h</button>
                        @endforeach
                    </form>
                    <form class="w-full" method="POST" action="{{ route('notifications.snooze') }}">
                        @csrf
                        <button class="btn btn-ghost btn-xs w-full" name="hours" value="off" type="submit">Until I turn
                            them back on</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</div>
