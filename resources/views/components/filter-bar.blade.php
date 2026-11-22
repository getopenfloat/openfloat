@props(['action', 'label' => 'Filter results', 'messages' => []])

<form method="GET" action="{{ $action }}" role="search" aria-label="{{ $label }}"
    class="border-border bg-card rounded-xl border p-4">
    @if ($messages)
        <ul class="text-destructive mb-3 text-sm" role="alert">
            @foreach ($messages as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    @endif

    <div class="grid gap-3 sm:grid-cols-2 lg:flex lg:flex-wrap lg:items-end">
        {{ $slot }}

        <div class="flex shrink-0 gap-2 sm:col-span-2">
            <button class="btn btn-primary btn-sm h-10" type="submit">Apply</button>
            <a class="btn btn-secondary btn-sm h-10" href="{{ $action }}">Clear</a>
        </div>
    </div>
</form>
