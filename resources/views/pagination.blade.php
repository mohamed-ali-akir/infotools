{{--
    Liens de pagination du portail (déclarée dans AppServiceProvider : Paginator::defaultView).
    $paginator est fourni par Laravel quand une vue appelle {{ $liste->links() }}.
--}}
@if ($paginator->hasPages())
    <nav class="pagination" aria-label="Pagination">
        @if ($paginator->onFirstPage())
            <span>« Précédent</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev">« Précédent</a>
        @endif

        <span>Page {{ $paginator->currentPage() }} sur {{ $paginator->lastPage() }}</span>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next">Suivant »</a>
        @else
            <span>Suivant »</span>
        @endif
    </nav>
@endif
