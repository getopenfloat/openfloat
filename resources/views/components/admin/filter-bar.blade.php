@props(['action', 'label' => 'Filter results', 'messages' => []])

<form method="GET" action="{{ $action }}" role="search" aria-label="{{ $label }}"
    {{ $attributes->class(['border-border bg-card rounded-xl border p-4']) }}>
    <ul class="text-destructive text-sm has-[li]:mb-3" role="alert" data-filter-messages>
        @foreach ($messages as $message)
            <li>{{ $message }}</li>
        @endforeach
    </ul>

    <div class="grid gap-3 sm:grid-cols-2 lg:flex lg:flex-wrap lg:items-end">
        {{ $slot }}

        <div class="flex gap-2">
            <button class="btn btn-primary btn-sm h-10" type="submit">Apply</button>
            <a class="btn btn-secondary btn-sm h-10" href="{{ $action }}" data-clear-filters>Clear</a>
        </div>
    </div>
</form>
