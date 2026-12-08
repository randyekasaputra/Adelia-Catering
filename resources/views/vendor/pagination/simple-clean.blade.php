@if ($paginator->hasPages())
<nav role="navigation" aria-label="Navigasi Halaman" class="flex flex-col sm:flex-row items-center justify-between gap-3 bg-white px-4 py-3 rounded-2xl border border-slate-200/70 shadow-sm">
    <p class="text-xs text-slate-500">
        Halaman <strong class="text-slate-800">{{ $paginator->currentPage() }}</strong> dari <strong class="text-slate-800">{{ $paginator->lastPage() }}</strong>
        <span class="text-slate-300 mx-1.5">&bull;</span>
        <span>{{ $paginator->total() }} menu</span>
    </p>

    <div class="flex items-center gap-1">
        {{-- Tombol Sebelumnya --}}
        @if ($paginator->onFirstPage())
            <span class="w-8 h-8 rounded-xl flex items-center justify-center text-slate-300 bg-slate-50 cursor-not-allowed text-xs">
                <i class="fa-solid fa-chevron-left"></i>
            </span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev"
               class="w-8 h-8 rounded-xl flex items-center justify-center text-slate-600 hover:bg-slate-100 hover:text-slate-900 transition text-xs"
               aria-label="Sebelumnya">
                <i class="fa-solid fa-chevron-left"></i>
            </a>
        @endif

        {{-- Nomor Halaman Ringkas --}}
        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="px-1.5 text-xs text-slate-400 select-none">{{ $element }}</span>
            @endif

            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span aria-current="page"
                              class="min-w-[32px] h-8 px-2.5 rounded-xl flex items-center justify-center bg-slate-900 text-white text-xs font-bold shadow-sm">
                            {{ $page }}
                        </span>
                    @else
                        <a href="{{ $url }}"
                           class="min-w-[32px] h-8 px-2.5 rounded-xl flex items-center justify-center text-slate-600 hover:bg-slate-100 hover:text-slate-900 transition text-xs font-semibold">
                            {{ $page }}
                        </a>
                    @endif
                @endforeach
            @endif
        @endforeach

        {{-- Tombol Berikutnya --}}
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next"
               class="w-8 h-8 rounded-xl flex items-center justify-center text-slate-600 hover:bg-slate-100 hover:text-slate-900 transition text-xs"
               aria-label="Berikutnya">
                <i class="fa-solid fa-chevron-right"></i>
            </a>
        @else
            <span class="w-8 h-8 rounded-xl flex items-center justify-center text-slate-300 bg-slate-50 cursor-not-allowed text-xs">
                <i class="fa-solid fa-chevron-right"></i>
            </span>
        @endif
    </div>
</nav>
@endif
