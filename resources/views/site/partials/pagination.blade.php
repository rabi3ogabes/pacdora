@if ($paginator->hasPages())
    <nav class="mt-14 flex items-center justify-center gap-1.5" aria-label="Pagination">
        @if ($paginator->onFirstPage())
            <span class="btn border border-line text-ink-3 opacity-50" aria-disabled="true">Previous</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="btn-ghost">Previous</a>
        @endif
        <div class="hidden items-center gap-1 px-2 sm:flex">
            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="px-2 text-ink-3">…</span>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" class="grid size-10 place-items-center rounded-full bg-ink text-sm text-paper">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="grid size-10 place-items-center rounded-full text-sm text-ink-2 transition hover:bg-paper-2" aria-label="Page {{ $page }}">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach
        </div>
        <span class="px-3 text-sm text-ink-3 sm:hidden">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }}</span>
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="btn-ghost">Next</a>
        @else
            <span class="btn border border-line text-ink-3 opacity-50" aria-disabled="true">Next</span>
        @endif
    </nav>
@endif
