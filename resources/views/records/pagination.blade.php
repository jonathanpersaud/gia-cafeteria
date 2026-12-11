@if ($paginator->hasPages())
    <nav class="pager" aria-label="Pages">
        @if ($paginator->onFirstPage())<span class="btn is-disabled">Previous</span>@else<a class="btn" href="{{ $paginator->previousPageUrl() }}" rel="prev">Previous</a>@endif
        <span class="muted small">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }} · {{ $paginator->total() }} in all</span>
        @if ($paginator->hasMorePages())<a class="btn" href="{{ $paginator->nextPageUrl() }}" rel="next">Next</a>@else<span class="btn is-disabled">Next</span>@endif
    </nav>
@endif
