@if ($paginator->hasPages())
<nav class="khata-pagination" role="navigation" aria-label="Pagination">
    <div class="khata-page-nav">
        @if ($paginator->onFirstPage())
            <span class="khata-page-btn khata-page-btn--disabled" aria-disabled="true">
                <i class="bi bi-chevron-left"></i> Prev
            </span>
        @else
            <a class="khata-page-btn" href="{{ $paginator->previousPageUrl() }}" rel="prev">
                <i class="bi bi-chevron-left"></i> Prev
            </a>
        @endif

        @if ($paginator->hasMorePages())
            <a class="khata-page-btn" href="{{ $paginator->nextPageUrl() }}" rel="next">
                Next <i class="bi bi-chevron-right"></i>
            </a>
        @else
            <span class="khata-page-btn khata-page-btn--disabled" aria-disabled="true">
                Next <i class="bi bi-chevron-right"></i>
            </span>
        @endif
    </div>
</nav>
@endif
