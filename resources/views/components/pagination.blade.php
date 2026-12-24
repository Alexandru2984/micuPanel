@if ($paginator->hasPages())
    <nav aria-label="Pages" class="flex items-center justify-between gap-4">
        @if ($paginator->onFirstPage())<span class="btn pointer-events-none opacity-50" aria-hidden="true">Previous</span>@else<a class="btn" rel="prev" href="{{ $paginator->previousPageUrl() }}">Previous</a>@endif
        <span class="text-sm text-ink-3">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>
        @if ($paginator->hasMorePages())<a class="btn" rel="next" href="{{ $paginator->nextPageUrl() }}">Next</a>@else<span class="btn pointer-events-none opacity-50" aria-hidden="true">Next</span>@endif
    </nav>
@endif
