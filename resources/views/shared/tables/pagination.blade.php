@if($paginator->hasPages())
<nav class="pagination module-pagination" role="navigation" aria-label="Table pages">
@if($paginator->onFirstPage())<span class="page-item disabled"><span class="page-link" aria-disabled="true">Previous</span></span>@else<a class="page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev">Previous</a>@endif
<span class="module-page-position" aria-live="polite">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>
@if($paginator->hasMorePages())<a class="page-link" href="{{ $paginator->nextPageUrl() }}" rel="next">Next</a>@else<span class="page-item disabled"><span class="page-link" aria-disabled="true">Next</span></span>@endif
</nav>
@endif
