@if ($paginator->hasPages())
    <nav class="grid grid-cols-[auto_minmax(0,1fr)_auto] items-center gap-2" aria-label="Pagination">
        @if ($paginator->onFirstPage())
            <span class="btn btn-sm border-border w-24 cursor-not-allowed border opacity-40"
                aria-disabled="true">Previous</span>
        @else
            <a class="btn btn-sm border-border bg-card hover:bg-background w-24 border"
                href="{{ $paginator->previousPageUrl() }}" rel="prev">Previous</a>
        @endif

        <div class="flex min-w-0 flex-wrap items-center justify-center gap-1">
            <span class="text-foreground/60 text-sm sm:hidden" aria-current="page">
                {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}
            </span>
            <div class="hidden flex-wrap items-center justify-center gap-1 sm:flex">
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span class="text-foreground/60 px-2" aria-hidden="true">{{ $element }}</span>
                    @else
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span class="btn btn-primary btn-sm size-8 cursor-default p-0"
                                    aria-current="page">{{ $page }}</span>
                            @else
                                <a class="btn btn-ghost btn-sm size-8 p-0" href="{{ $url }}"
                                    aria-label="Go to page {{ $page }}">{{ $page }}</a>
                            @endif
                        @endforeach
                    @endif
                @endforeach
            </div>
        </div>

        @if ($paginator->hasMorePages())
            <a class="btn btn-sm border-border bg-card hover:bg-background w-24 border"
                href="{{ $paginator->nextPageUrl() }}" rel="next">Next</a>
        @else
            <span class="btn btn-sm border-border w-24 cursor-not-allowed border opacity-40"
                aria-disabled="true">Next</span>
        @endif
    </nav>
@endif
