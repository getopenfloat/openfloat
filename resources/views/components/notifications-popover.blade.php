@use('App\Enums\NotificationKind')

@php
    $visibleEvents = auth()
        ->user()
        ->events()
        // Withdrawing an auction stops it and then deletes it; only show the "deleted" one.
        ->where(
            fn($query) => $query
                ->where('event.kind', '!=', NotificationKind::Stopped)
                ->orWhereHas('listing', fn($listing) => $listing->whereNull('deleted_at')),
        );
    $events = (clone $visibleEvents)
        ->with(['listing.snapshot', 'listing.purchase.buyer', 'purchase.buyer', 'purchase.listing.snapshot'])
        ->orderByDesc('event.id')
        ->limit(8)
        ->get();
    $unreadCount = (clone $visibleEvents)->wherePivotNull('read_at')->count();
    $snoozedUntil = auth()->user()->notificationSettings()->first()?->snoozed_until;
    $snoozed = $snoozedUntil?->isFuture() ?? false;
    // "Until I turn them back on" is stored as a date far in the future.
    $turnedOff = $snoozed && $snoozedUntil->isAfter(now()->addYear());
@endphp

<x-dropdown id="notifications-panel"
    class="w-full lg:absolute lg:right-0 lg:top-full lg:z-50 lg:w-72 lg:max-w-[calc(100vw-3rem)]" role="region"
    aria-labelledby="notifications-heading">
    <x-slot:trigger class="btn-ghost btn-square" data-notifications :data-events-url="route('notifications.events')" :data-read-url="route('notifications.read')"
        :data-csrf="csrf_token()" :data-has-unread="$unreadCount > 0" :aria-label="'Notifications' . ($snoozed ? ', snoozed' : ($unreadCount ? ', ' . $unreadCount . ' unread' : ''))">
        <span class="relative shrink-0" aria-hidden="true">
            <x-icons.bell class="size-5" :snoozed="$snoozed" />
            {{-- No dot while snoozed: the notifications wait until the snooze ends. --}}
            @if ($unreadCount && !$snoozed)
                <span class="bg-primary absolute -right-0.5 -top-0.5 size-2 rounded-full" data-unread-dot></span>
            @endif
        </span>
        <span class="lg:hidden">Notifications</span>
    </x-slot:trigger>
    <div class="overflow-hidden rounded-lg">
        <h2 class="border-border border-b px-4 py-3 text-sm font-semibold" id="notifications-heading">Notifications
        </h2>
        <ul class="divide-border max-h-80 divide-y overflow-y-auto" data-notification-list>
            @forelse ($events as $event)
                @php($listingId = $event->kind === NotificationKind::Deleted ? null : $event->listing_id ?? $event->purchase?->listing_id)
                <li @class(['relative px-4 py-3', 'hover:bg-foreground/5' => $listingId])>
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
        <div class="border-border flex flex-wrap items-center gap-1 border-t px-4 py-2 text-xs"
            data-notification-settings>
            @if ($snoozed)
                <span class="text-foreground/60 mr-auto">
                    @if ($turnedOff)
                        Notifications are off
                    @else
                        Snoozed until
                        <time data-local-time="smart"
                            datetime="{{ $snoozedUntil->toIso8601String() }}">{{ $snoozedUntil->isToday() ? $snoozedUntil->format('H:i') : $snoozedUntil->format('M j, H:i') }}</time>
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
                    <button class="btn btn-ghost btn-xs w-full" name="hours" value="off" type="submit">Until I
                        turn
                        them back on</button>
                </form>
            @endif
            <a class="btn btn-ghost btn-xs w-full" href="{{ route('notifications.settings') }}">Notification
                settings</a>
        </div>
    </div>
</x-dropdown>
