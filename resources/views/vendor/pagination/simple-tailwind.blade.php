@if ($paginator->hasPages())
    <nav class="flex items-center justify-between gap-2" aria-label="Pagination">
        @if ($paginator->onFirstPage())
            <span class="btn btn-xs cursor-not-allowed opacity-40" aria-disabled="true">Previous</span>
        @else
            <a class="btn btn-xs" href="{{ $paginator->previousPageUrl() }}" rel="prev">Previous</a>
        @endif

        <span aria-current="page" aria-label="Current page">{{ $paginator->currentPage() }}</span>

        @if ($paginator->hasMorePages())
            <a class="btn btn-xs" href="{{ $paginator->nextPageUrl() }}" rel="next">Next</a>
        @else
            <span class="btn btn-xs cursor-not-allowed opacity-40" aria-disabled="true">Next</span>
        @endif
    </nav>
@endif
