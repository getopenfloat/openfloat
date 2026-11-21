@php
    $events = auth()->user()->events()->with('purchase')->orderByDesc('event.id')->limit(8)->get();
    $unreadCount = auth()->user()->notifications()->whereNull('read_at')->count();
@endphp

<div class="relative" data-dropdown data-notifications data-read-url="{{ route('notifications.read') }}"
    data-csrf="{{ csrf_token() }}">
    <button class="btn btn-ghost btn-sm btn-square" type="button" data-dropdown-trigger
        aria-label="Notifications{{ $unreadCount ? ', ' . $unreadCount . ' unread' : '' }}" aria-expanded="false"
        aria-controls="notifications-panel">
        <span class="relative shrink-0" aria-hidden="true">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"
                stroke-linecap="round" stroke-linejoin="round">
                <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9" />
                <path d="M10 21h4" />
            </svg>
            @if ($unreadCount)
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
                                aria-label="{{ $event->summary }}"></a>
                        @endif
                        <p class="{{ $event->pivot->read_at ? 'text-foreground/60' : 'font-medium' }} text-sm">
                            {{ $event->summary }}</p>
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
        </div>
    </div>
</div>
