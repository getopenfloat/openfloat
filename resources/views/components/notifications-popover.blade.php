@php
    $events = auth()->user()->events()->orderByDesc('event.id')->limit(8)->get();
    $unreadCount = auth()->user()->notifications()->whereNull('read_at')->count();
@endphp

<div class="relative" data-dropdown>
    <button class="btn btn-ghost btn-sm btn-square relative" type="button" data-dropdown-trigger
        aria-label="Notifications{{ $unreadCount ? ', ' . $unreadCount . ' unread' : '' }}" aria-expanded="false"
        aria-controls="notifications-panel">
        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"
            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9" />
            <path d="M10 21h4" />
        </svg>
        @if ($unreadCount)
            <span class="bg-primary absolute right-1 top-1 size-2 rounded-full" aria-hidden="true"></span>
        @endif
    </button>
    <div class="absolute right-0 top-full z-50 w-72 max-w-[calc(100vw-3rem)] pt-2" id="notifications-panel"
        data-dropdown-panel hidden role="region" aria-labelledby="notifications-heading" tabindex="0">
        <div class="border-border bg-card overflow-hidden rounded-lg border shadow-lg">
            <h2 class="border-border border-b px-4 py-3 text-sm font-semibold" id="notifications-heading">Notifications
            </h2>
            <ul class="divide-border max-h-80 divide-y overflow-y-auto">
                @forelse ($events as $event)
                    <li class="px-4 py-3">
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
