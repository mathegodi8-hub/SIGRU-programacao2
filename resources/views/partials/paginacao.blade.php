@if ($paginator->hasPages())
    <nav class="paginacao" aria-label="Paginação">
        @if ($paginator->onFirstPage())
            <span class="btn btn-outline-secondary btn-sm disabled">‹ Anterior</span>
        @else
            <a class="btn btn-outline-secondary btn-sm" href="{{ $paginator->previousPageUrl() }}" rel="prev">‹ Anterior</a>
        @endif
        <span class="text-muted small">Página {{ $paginator->currentPage() }} de {{ $paginator->lastPage() }} · {{ $paginator->total() }} registros</span>
        @if ($paginator->hasMorePages())
            <a class="btn btn-outline-secondary btn-sm" href="{{ $paginator->nextPageUrl() }}" rel="next">Próxima ›</a>
        @else
            <span class="btn btn-outline-secondary btn-sm disabled">Próxima ›</span>
        @endif
    </nav>
@endif
