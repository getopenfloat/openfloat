@props(['title', 'columns', 'paginator', 'empty' => 'Nothing to show yet.'])

@php
    $pageLinks = [
        'Previous page' => [$paginator->previousPageUrl(), 'left'],
        'Next page' => [$paginator->nextPageUrl(), 'right'],
    ];
@endphp

<x-admin.table-compact :title="$title" :columns="$columns" :empty="$empty" {{ $attributes }}>
    <x-slot:icon>{{ $icon ?? '' }}</x-slot:icon>
    <x-slot:colgroup>{{ $colgroup ?? '' }}</x-slot:colgroup>
    <x-slot:action>
        <div class="ml-auto flex items-center gap-2" data-table-pagination>
            <span class="text-foreground-muted text-sm">{{ $paginator->currentPage() }} /
                {{ $paginator->lastPage() }}</span>
            @foreach ($pageLinks as $label => [$url, $direction])
                @if ($url)
                    <a class="btn btn-square rounded-full" href="{{ $url }}" aria-label="{{ $label }}">
                        <x-icons.chevron :direction="$direction" class="size-4" />
                    </a>
                @else
                    <button class="btn btn-square rounded-full" type="button" aria-label="{{ $label }}" disabled>
                        <x-icons.chevron :direction="$direction" class="size-4" />
                    </button>
                @endif
            @endforeach
        </div>
    </x-slot:action>
    {{ $slot }}
</x-admin.table-compact>
