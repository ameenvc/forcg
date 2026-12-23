<div class="assessment-results-bar assessment-page-footer">
    <span>{{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }} of {{ number_format($paginator->total()) }} {{ $rowLabel }}</span>
    {{ $paginator->links('shared.tables.pagination') }}
</div>
