<div class="pager">
    <span>{{ __('عرض :first إلى :last من :total نتيجة', ['first' => $paginator->firstItem() ?? 0, 'last' => $paginator->lastItem() ?? 0, 'total' => $paginator->total()]) }}</span>
    <div class="pager-links">
        @if ($paginator->onFirstPage())
            <span class="disabled">{{ __('السابق') }}</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}">{{ __('السابق') }}</a>
        @endif

        @foreach ($paginator->getUrlRange(max(1, $paginator->currentPage() - 2), min($paginator->lastPage(), $paginator->currentPage() + 2)) as $page => $url)
            @if ($page === $paginator->currentPage())
                <span class="is-active">{{ $page }}</span>
            @else
                <a href="{{ $url }}">{{ $page }}</a>
            @endif
        @endforeach

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}">{{ __('التالي') }}</a>
        @else
            <span class="disabled">{{ __('التالي') }}</span>
        @endif
    </div>
</div>
