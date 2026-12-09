@props([
    'paginator',
    'options' => [50, 100, 200],
    'label'   => 'records',
])

@php
    $current = (string) request('per_page', 50);
@endphp

@if($paginator->total() > 0)
    <div class="khata-pagination-bar">
        {{-- Rows-per-page (show more / less) --}}
        <div class="khata-perpage" role="group" aria-label="Rows per page">
            <span class="khata-perpage__label"><i class="bi bi-list-ul"></i> Show</span>
            @foreach($options as $opt)
                <a href="{{ request()->fullUrlWithQuery(['per_page' => $opt, 'page' => 1]) }}"
                   class="khata-perpage__opt {{ $current === (string) $opt ? 'is-active' : '' }}"
                   aria-label="Show {{ $opt }} per page">{{ $opt }}</a>
            @endforeach
            <a href="{{ request()->fullUrlWithQuery(['per_page' => 'all', 'page' => 1]) }}"
               class="khata-perpage__opt {{ strtolower($current) === 'all' ? 'is-active' : '' }}"
               aria-label="Show all">All</a>
            <span class="khata-perpage__total">{{ number_format($paginator->total()) }} {{ $label }}</span>
        </div>

        {{-- Page links --}}
        <div class="khata-pagination-links">
            {{ $paginator->onEachSide(1)->links() }}
        </div>
    </div>
@endif
