@if ($paginator->hasPages())
    <nav class="flex items-center justify-between gap-2" aria-label="Pagination">
        @if ($paginator->onFirstPage())
            <button type="button" class="btn btn-xs" disabled>Previous</button>
        @else
            <a class="btn btn-xs" href="{{ $paginator->previousPageUrl() }}" rel="prev">Previous</a>
        @endif

        <span aria-current="page">{{ $paginator->currentPage() }}</span>

        @if ($paginator->hasMorePages())
            <a class="btn btn-xs" href="{{ $paginator->nextPageUrl() }}" rel="next">Next</a>
        @else
            <button type="button" class="btn btn-xs" disabled>Next</button>
        @endif
    </nav>
@endif
