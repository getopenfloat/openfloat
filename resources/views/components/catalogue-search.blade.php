@props(['action', 'query', 'results'])

<form class="mb-8 flex max-w-xl gap-3" method="GET" action="{{ $action }}" role="search" data-live-search>
    <div class="relative flex-1">
        <x-icons.search
            class="text-foreground-muted pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2"
            stroke-width="2" />
        <label class="sr-only" for="catalogue-query">Item name</label>
        <input class="input w-full pl-9" id="catalogue-query" name="query" type="search" maxlength="100"
            value="{{ $query }}" placeholder="e.g. AK-47 | Redline" autofocus>
    </div>
    <noscript><button class="btn btn-primary" type="submit">Search</button></noscript>
</form>

{{ $before ?? '' }}

<div data-live-results>
    @if ($results->isEmpty())
        <p class="card text-foreground-muted p-6">No catalogue items match "{{ $query }}".</p>
    @else
        <ul class="grid gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4">{{ $slot }}</ul>
    @endif
    <div class="mt-6">{{ $results->links() }}</div>
</div>
