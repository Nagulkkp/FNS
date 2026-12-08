@if ($paginator->hasPages())
<nav class="khata-pagination" role="navigation" aria-label="Pagination">
    @if ($paginator->firstItem())
        <span class="khata-page-info">
            {{ number_format($paginator->firstItem()) }}–{{ number_format($paginator->lastItem()) }}
            <span class="khata-page-info-sep">of</span>
            {{ number_format($paginator->total()) }}
        </span>
    @endif
    <div class="khata-page-nav">
        {{-- Previous --}}
        @if ($paginator->onFirstPage())
            <span class="khata-page-btn khata-page-btn--disabled" aria-disabled="true">
                <i class="bi bi-chevron-left"></i>
            </span>
        @else
            <a class="khata-page-btn" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Previous">
                <i class="bi bi-chevron-left"></i>
            </a>
        @endif

        {{-- Page numbers --}}
        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="khata-page-btn khata-page-btn--dots">···</span>
            @endif
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="khata-page-btn khata-page-btn--active" aria-current="page">{{ $page }}</span>
                    @else
                        <a class="khata-page-btn" href="{{ $url }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach

        {{-- Next --}}
        @if ($paginator->hasMorePages())
            <a class="khata-page-btn" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Next">
                <i class="bi bi-chevron-right"></i>
            </a>
        @else
            <span class="khata-page-btn khata-page-btn--disabled" aria-disabled="true">
                <i class="bi bi-chevron-right"></i>
            </span>
        @endif
    </div>
</nav>
@endif
