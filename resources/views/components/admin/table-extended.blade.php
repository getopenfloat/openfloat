@props(['title', 'columns', 'paginator', 'empty' => 'Nothing to show yet.'])

@php
    $pageLinks = [
        'Previous page' => [$paginator->previousPageUrl(), '‹'],
        'Next page' => [$paginator->nextPageUrl(), '›'],
    ];
@endphp

<x-admin.table-compact :title="$title" :columns="$columns" :empty="$empty" {{ $attributes }}>
    <x-slot:icon>{{ $icon ?? '' }}</x-slot:icon>
    <x-slot:colgroup>{{ $colgroup ?? '' }}</x-slot:colgroup>
    <x-slot:action>
        <div class="ml-auto flex items-center gap-2" data-table-pagination>
            <span class="text-foreground-muted text-sm">{{ $paginator->currentPage() }} /
                {{ $paginator->lastPage() }}</span>
            @foreach ($pageLinks as $label => [$url, $arrow])
                @if ($url)
                    <a class="btn btn-secondary btn-square rounded-full" href="{{ $url }}"
                        aria-label="{{ $label }}">{{ $arrow }}</a>
                @else
                    <button class="btn btn-secondary btn-square rounded-full" type="button"
                        aria-label="{{ $label }}" disabled>{{ $arrow }}</button>
                @endif
            @endforeach
        </div>
    </x-slot:action>
    {{ $slot }}
</x-admin.table-compact>
