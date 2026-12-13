@if ($paginator->hasPages())
    <nav class="pager" aria-label="Pagination">
        <div class="pager__info">
            Showing {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} of {{ $paginator->total() }}
        </div>
        <div class="pager__links">
            @if ($paginator->onFirstPage())
                <span class="pager__link is-disabled">Previous</span>
            @else
                <a class="pager__link" href="{{ $paginator->previousPageUrl() }}" rel="prev">Previous</a>
            @endif

            @foreach ($paginator->getUrlRange(max(1, $paginator->currentPage() - 2), min($paginator->lastPage(), $paginator->currentPage() + 2)) as $page => $url)
                @if ($page === $paginator->currentPage())
                    <span class="pager__link is-active" aria-current="page">{{ $page }}</span>
                @else
                    <a class="pager__link" href="{{ $url }}">{{ $page }}</a>
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a class="pager__link" href="{{ $paginator->nextPageUrl() }}" rel="next">Next</a>
            @else
                <span class="pager__link is-disabled">Next</span>
            @endif
        </div>
    </nav>
@endif
