@props(['action', 'label' => 'Filter results', 'messages' => []])

<form method="GET" action="{{ $action }}" role="search" aria-label="{{ $label }}"
    {{ $attributes->class(['card p-4']) }}>
    <ul class="text-destructive text-sm has-[li]:mb-3" aria-live="assertive" aria-atomic="true" data-filter-messages>
        @foreach ($messages as $message)
            <li>{{ $message }}</li>
        @endforeach
    </ul>

    <div class="grid gap-3 sm:grid-cols-2 lg:flex lg:flex-wrap lg:items-end">
        {{ $slot }}

        <div class="flex gap-2">
            <button class="btn btn-primary btn-sm min-h-10" type="submit">Apply</button>
            <a class="btn btn-sm min-h-10" href="{{ $action }}" data-clear-filters>Clear</a>
        </div>
    </div>
</form>
