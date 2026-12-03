@php
    $perPageId = 'perPage-'.str_replace(['.', '[', ']'], '-', $paginator->getPageName());
    $current = $paginator->currentPage();
    $last = max(1, $paginator->lastPage());
    $start = max(1, $current - 2);
    $end = min($last, $current + 2);
    $queryWithoutPage = request()->except(['page', 'per_page', $paginator->getPageName()]);
@endphp

@if ($paginator->total() > 0)
    <nav class="pagination-wrap" role="navigation" aria-label="Table pagination">
        <div class="pagination-summary" aria-live="polite">
            Showing <strong>{{ number_format($paginator->firstItem() ?? 0) }}</strong>&ndash;<strong>{{ number_format($paginator->lastItem() ?? 0) }}</strong>
            of <strong>{{ number_format($paginator->total()) }}</strong> records
        </div>

        <div class="pagination-controls">
            <form method="GET" action="{{ url()->current() }}" class="pagination-page-size" data-pjax-form>
                @foreach ($queryWithoutPage as $name => $value)
                    @if (is_array($value))
                        @foreach ($value as $nestedName => $nestedValue)
                            <input type="hidden" name="{{ $name }}[{{ $nestedName }}]" value="{{ $nestedValue }}">
                        @endforeach
                    @else
                        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                    @endif
                @endforeach
                <label for="{{ $perPageId }}">Rows</label>
                <select id="{{ $perPageId }}" name="per_page" onchange="this.form.requestSubmit ? this.form.requestSubmit() : this.form.submit()">
                    @foreach ([10, 20, 30, 50, 100] as $size)
                        <option value="{{ $size }}" @selected((int) $paginator->perPage() === $size)>{{ $size }}</option>
                    @endforeach
                </select>
            </form>

            <div class="pagination-pages">
                @if ($paginator->onFirstPage())
                    <span class="page-btn disabled" aria-disabled="true" aria-label="Previous page"><i class="fas fa-chevron-left"></i></span>
                @else
                    <a class="page-btn" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Previous page"><i class="fas fa-chevron-left"></i></a>
                @endif

                @if ($start > 1)
                    <a class="page-btn" href="{{ $paginator->url(1) }}" aria-label="Page 1">1</a>
                    @if ($start > 2)
                        <span class="page-ellipsis" aria-hidden="true">&hellip;</span>
                    @endif
                @endif

                @for ($page = $start; $page <= $end; $page++)
                    @if ($page === $current)
                        <span class="page-btn active" aria-current="page">{{ $page }}</span>
                    @else
                        <a class="page-btn" href="{{ $paginator->url($page) }}" aria-label="Page {{ $page }}">{{ $page }}</a>
                    @endif
                @endfor

                @if ($end < $last)
                    @if ($end < $last - 1)
                        <span class="page-ellipsis" aria-hidden="true">&hellip;</span>
                    @endif
                    <a class="page-btn" href="{{ $paginator->url($last) }}" aria-label="Page {{ $last }}">{{ $last }}</a>
                @endif

                @if ($paginator->hasMorePages())
                    <a class="page-btn" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Next page"><i class="fas fa-chevron-right"></i></a>
                @else
                    <span class="page-btn disabled" aria-disabled="true" aria-label="Next page"><i class="fas fa-chevron-right"></i></span>
                @endif
            </div>
        </div>
    </nav>
@endif
