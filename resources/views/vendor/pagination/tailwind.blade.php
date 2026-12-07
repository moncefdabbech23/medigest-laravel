{{-- Pagination au style MediGest V2 (remplace la vue par défaut de Laravel : pas de double « Précédent / Suivant ») --}}
@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination" class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-slate-500">
            {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} sur {{ $paginator->total() }}
        </p>

        <div class="flex items-center gap-1 rounded-full bg-white/70 p-1 shadow-sm">
            @if ($paginator->onFirstPage())
                <span class="grid size-9 place-items-center rounded-full text-slate-300" aria-disabled="true">‹</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="grid size-9 place-items-center rounded-full font-bold text-[#0b2a5b] hover:bg-white" aria-label="Page précédente">‹</a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="grid size-9 place-items-center text-sm text-slate-400">{{ $element }}</span>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" class="grid size-9 place-items-center rounded-full bg-[#0b2a5b] text-sm font-bold text-white">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="grid size-9 place-items-center rounded-full text-sm font-semibold text-slate-600 hover:bg-white">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="grid size-9 place-items-center rounded-full font-bold text-[#0b2a5b] hover:bg-white" aria-label="Page suivante">›</a>
            @else
                <span class="grid size-9 place-items-center rounded-full text-slate-300" aria-disabled="true">›</span>
            @endif
        </div>
    </nav>
@endif
