@if ($paginator->hasPages() || $paginator->total() > 0)
<nav class="pager" aria-label="Pagination">
  <span class="muted">Showing {{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }} of {{ $paginator->total() }}</span>
  @if ($paginator->hasPages())
  <span class="actions">
    @if ($paginator->onFirstPage())<span class="btn btn-outline btn-sm" aria-disabled="true" style="opacity:.5">Previous</span>
    @else<a class="btn btn-outline btn-sm" href="{{ $paginator->previousPageUrl() }}" rel="prev">Previous</a>@endif
    <span class="btn btn-sm" style="cursor:default">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>
    @if ($paginator->hasMorePages())<a class="btn btn-outline btn-sm" href="{{ $paginator->nextPageUrl() }}" rel="next">Next</a>
    @else<span class="btn btn-outline btn-sm" aria-disabled="true" style="opacity:.5">Next</span>@endif
  </span>
  @endif
</nav>
@endif
