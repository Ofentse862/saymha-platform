@if ($paginator->hasPages())
<nav class="pager" aria-label="Pagination" style="display:flex;gap:10px;align-items:center;margin:22px 0;flex-wrap:wrap">
 @if ($paginator->onFirstPage())<span class="btn line small" aria-disabled="true" style="opacity:.45">Previous</span>@else<a class="btn line small" href="{{ $paginator->previousPageUrl() }}" rel="prev">Previous</a>@endif
 <span class="small muted">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>
 @if ($paginator->hasMorePages())<a class="btn line small" href="{{ $paginator->nextPageUrl() }}" rel="next">Next</a>@else<span class="btn line small" aria-disabled="true" style="opacity:.45">Next</span>@endif
</nav>
@endif
