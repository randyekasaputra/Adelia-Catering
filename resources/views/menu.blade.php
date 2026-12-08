@extends('layouts.app')

@section('content')
<section class="py-4 sm:py-14 bg-[#fafaf9] min-h-screen">
    <div class="container mx-auto px-4 sm:px-6 lg:px-8 max-w-6xl">

        <!-- Header Bersih & Minimalis -->
        <div class="max-w-2xl mx-auto text-center mb-4 sm:mb-10">
            <span class="hidden sm:inline-flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-widest text-primary mb-2">
                Katalog Hidangan
            </span>
            <h1 class="text-xl sm:text-4xl font-serif font-bold text-slate-900 tracking-tight mb-1 sm:mb-2.5">
                Pilihan Menu Kami
            </h1>
            <p class="text-slate-500 text-xs sm:text-base leading-relaxed hidden sm:block">
                Temukan ragam hidangan nusantara dan aneka jajanan segar untuk berbagai acara Anda.
            </p>
        </div>

        <!-- Toolbar Filter Modern & Ringkas (App-Like di Mobile) -->
        <div class="bg-white rounded-2xl sm:rounded-3xl border border-slate-200/70 shadow-[0_4px_20px_rgba(15,23,42,0.03)] p-3 sm:p-5 mb-4 sm:mb-7 space-y-2.5 sm:space-y-4">
            <!-- Baris 1: Pencarian + Filter (Mobile) / Kategori + Pencarian (Desktop) -->
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-2.5 sm:gap-3.5">
                <!-- Pill Kategori Utama -->
                <div class="order-2 lg:order-1 grid grid-cols-3 sm:inline-flex items-center gap-1 bg-slate-100/80 p-1 rounded-xl sm:rounded-full">
                    <a href="{{ url('/menu') }}"
                        class="shrink-0 whitespace-nowrap px-2.5 sm:px-4 py-1.5 rounded-lg sm:rounded-full text-[11px] sm:text-xs font-semibold transition-all flex items-center justify-center gap-1 {{ $category === 'all' ? 'bg-slate-900 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                        <span>Semua</span>
                        <span class="text-[10px] opacity-75">({{ $counts['all'] }})</span>
                    </a>
                    <a href="{{ url('/menu?category=makanan_utama') }}"
                        class="shrink-0 whitespace-nowrap px-2.5 sm:px-4 py-1.5 rounded-lg sm:rounded-full text-[11px] sm:text-xs font-semibold transition-all flex items-center justify-center gap-1 {{ ($category === 'makanan_utama' || $category === 'makanan') ? 'bg-slate-900 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                        <span>Makanan</span>
                        <span class="text-[10px] opacity-75">({{ $counts['makanan'] }})</span>
                    </a>
                    <a href="{{ url('/menu?category=snack') }}"
                        class="shrink-0 whitespace-nowrap px-2.5 sm:px-4 py-1.5 rounded-lg sm:rounded-full text-[11px] sm:text-xs font-semibold transition-all flex items-center justify-center gap-1 {{ $category === 'snack' ? 'bg-slate-900 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900' }}">
                        <span>Snack</span>
                        <span class="text-[10px] opacity-75">({{ $counts['snack'] }})</span>
                    </a>
                </div>

                <!-- Form Pencarian + Bottom Sheet Filter (Mobile) / Inline Filter (Desktop) -->
                <form method="GET" action="{{ url('/menu') }}" id="menu-filter-form" class="order-1 lg:order-2 flex flex-wrap sm:flex-nowrap items-center gap-2 flex-1 lg:max-w-xl justify-end">
                    <input type="hidden" name="category" value="{{ $category }}">
                    @if($subcategory !== 'all')
                        <input type="hidden" name="subcategory" value="{{ $subcategory }}">
                    @endif

                    <div class="flex items-center gap-2 w-full sm:flex-1 sm:min-w-[160px]">
                        <div class="relative flex-1">
                            <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama menu..."
                                class="w-full pl-9 pr-14 sm:pr-3 py-2 rounded-xl border border-slate-200 bg-slate-50/70 text-xs sm:text-sm text-slate-800 outline-none focus:bg-white focus:border-primary transition">
                            <i class="fa-solid fa-magnifying-glass text-slate-400 text-xs absolute left-3 top-1/2 -translate-y-1/2"></i>
                            <button type="submit" class="sm:hidden absolute right-1.5 top-1/2 -translate-y-1/2 px-2.5 py-1 rounded-lg bg-primary text-white text-[11px] font-bold">
                                Cari
                            </button>
                        </div>

                        <!-- Tombol Buka Bottom Sheet Filter di Mobile -->
                        <button type="button" onclick="toggleMobileFilterSheet(true)"
                            class="sm:hidden shrink-0 px-3 py-2 rounded-xl border {{ ($sort !== 'default' || $minPrice || $maxPrice) ? 'border-primary bg-amber-50 text-primary' : 'border-slate-200 bg-white text-slate-700' }} text-xs font-semibold transition flex items-center gap-1.5"
                            aria-label="Filter dan Urutkan">
                            <i class="fa-solid fa-sliders text-xs"></i>
                            <span>Filter</span>
                        </button>
                    </div>

                    <!-- Backdrop Bottom Sheet Mobile -->
                    <div id="mobile-filter-backdrop" onclick="toggleMobileFilterSheet(false)"
                        class="hidden fixed inset-0 z-40 bg-slate-900/40 backdrop-blur-[1px] sm:hidden"></div>

                    <!-- Panel Filter: Bottom Sheet di Mobile, Inline di Desktop -->
                    <div id="menu-filter-sheet"
                        class="hidden sm:flex sm:flex-wrap sm:items-center sm:gap-2 fixed inset-x-0 bottom-0 z-50 bg-white rounded-t-3xl p-5 pb-24 shadow-2xl border-t border-slate-200 sm:static sm:p-0 sm:pb-0 sm:bg-transparent sm:shadow-none sm:border-0 sm:rounded-none">

                        <!-- Header Bottom Sheet (Mobile Only) -->
                        <div class="flex sm:hidden items-center justify-between pb-3 mb-4 border-b border-slate-100">
                            <h3 class="text-sm font-bold text-slate-900">Filter &amp; Urutkan</h3>
                            <button type="button" onclick="toggleMobileFilterSheet(false)"
                                class="w-8 h-8 rounded-full bg-slate-100 text-slate-500 flex items-center justify-center text-sm"
                                aria-label="Tutup Filter">
                                <i class="fa-solid fa-xmark"></i>
                            </button>
                        </div>

                        <div class="mb-4 sm:mb-0">
                            <label class="block sm:hidden text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">Urutkan</label>
                            <select name="sort" onchange="if (window.innerWidth >= 640) this.form.submit()"
                                class="w-full sm:w-auto px-3 py-2.5 sm:py-2 rounded-xl border border-slate-200 bg-slate-50/70 text-xs font-medium text-slate-700 outline-none focus:bg-white focus:border-primary transition">
                                <option value="default" {{ $sort === 'default' ? 'selected' : '' }}>Urutan Standar</option>
                                <option value="price_asc" {{ $sort === 'price_asc' ? 'selected' : '' }}>Termurah</option>
                                <option value="price_desc" {{ $sort === 'price_desc' ? 'selected' : '' }}>Termahal</option>
                                <option value="popularity" {{ $sort === 'popularity' ? 'selected' : '' }}>Terpopuler</option>
                            </select>
                        </div>

                        <button type="button" onclick="document.getElementById('price-filter-row').classList.toggle('sm:hidden')"
                            class="hidden sm:flex px-3 py-2 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-xs font-semibold text-slate-600 transition items-center gap-1.5 shrink-0"
                            title="Filter Harga">
                            <i class="fa-solid fa-sliders text-[11px]"></i>
                            <span>Harga</span>
                        </button>

                        <button type="submit" class="hidden sm:inline-flex px-4 py-2 rounded-xl bg-primary hover:bg-amber-700 text-white text-xs font-bold transition shrink-0">
                            Cari
                        </button>

                        <!-- Rentang Harga (Terbuka di Bottom Sheet Mobile, Toggle di Desktop) -->
                        <div id="price-filter-row" class="{{ ($minPrice || $maxPrice) ? 'flex' : 'flex sm:hidden' }} w-full flex-col sm:flex-row sm:items-center gap-2 sm:pt-2 sm:border-t sm:border-slate-100 sm:mt-1">
                            <span class="text-[11px] font-bold sm:font-semibold uppercase sm:normal-case tracking-wider sm:tracking-normal text-slate-500 sm:text-slate-400">Rentang Harga</span>
                            <div class="flex items-center gap-2 w-full sm:w-auto">
                                <input type="number" name="min_price" value="{{ $minPrice }}" placeholder="Min Rp" min="0"
                                    class="flex-1 sm:w-28 sm:flex-none px-3 py-2 sm:py-1.5 rounded-xl sm:rounded-lg border border-slate-200 bg-slate-50 text-xs outline-none focus:bg-white focus:border-primary">
                                <span class="text-slate-300">&ndash;</span>
                                <input type="number" name="max_price" value="{{ $maxPrice }}" placeholder="Max Rp" min="0"
                                    class="flex-1 sm:w-28 sm:flex-none px-3 py-2 sm:py-1.5 rounded-xl sm:rounded-lg border border-slate-200 bg-slate-50 text-xs outline-none focus:bg-white focus:border-primary">
                            </div>
                        </div>

                        <!-- Tombol Aksi Bottom Sheet (Mobile Only) -->
                        <div class="grid grid-cols-2 gap-2.5 mt-5 pt-4 border-t border-slate-100 sm:hidden">
                            <a href="{{ url('/menu') }}" class="py-2.5 rounded-xl border border-slate-200 text-slate-700 text-xs font-bold text-center">
                                Reset
                            </a>
                            <button type="submit" class="py-2.5 rounded-xl bg-primary text-white text-xs font-bold">
                                Terapkan Filter
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Baris 2: Subkategori Minimalis (shrink-0 agar tidak pernah bertumpuk!) -->
            @php
                $visibleSubs = collect();
                foreach ($parentCategories as $p) {
                    if ($category === 'all' || ($category === 'snack' && $p->service_type === 'snack') || (($category === 'makanan_utama' || $category === 'makanan') && $p->service_type === 'makanan_utama')) {
                        $visibleSubs = $visibleSubs->merge($p->children);
                    }
                }
            @endphp
            @if($visibleSubs->isNotEmpty())
            <div class="flex sm:flex-wrap items-center gap-2 pt-2.5 sm:pt-3 border-t border-slate-100 overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                <a href="{{ url('/menu?category=' . $category) }}"
                    class="shrink-0 whitespace-nowrap px-3 py-1.5 rounded-full text-[11px] font-medium transition {{ $subcategory === 'all' ? 'bg-amber-50 text-primary border border-amber-200 font-semibold' : 'bg-slate-50 sm:bg-transparent text-slate-600 hover:bg-slate-100 hover:text-slate-800 border border-slate-200/60 sm:border-transparent' }}">
                    Semua Subkategori
                </a>
                @foreach($visibleSubs as $sub)
                <a href="{{ url('/menu?category=' . ($sub->service_type ?? $category) . '&subcategory=' . $sub->id) }}"
                    class="shrink-0 whitespace-nowrap px-3 py-1.5 rounded-full text-[11px] font-medium transition {{ (string)$subcategory === (string)$sub->id ? 'bg-amber-50 text-primary border border-amber-200 font-semibold' : 'bg-slate-50 sm:bg-transparent text-slate-600 hover:bg-slate-100 hover:text-slate-800 border border-slate-200/60 sm:border-transparent' }}">
                    {{ $sub->name }}
                </a>
                @endforeach
            </div>
            @endif
        </div>

        <script>
            function toggleMobileFilterSheet(open) {
                const sheet = document.getElementById('menu-filter-sheet');
                const backdrop = document.getElementById('mobile-filter-backdrop');
                if (!sheet || !backdrop) return;
                sheet.classList.toggle('hidden', !open);
                backdrop.classList.toggle('hidden', !open);
            }
        </script>

        <!-- Info Jumlah Produk -->
        <div class="flex items-center justify-between mb-5 px-1 text-xs text-slate-500">
            <span>Menampilkan <strong class="text-slate-800">{{ $menus->count() }}</strong> dari <strong class="text-slate-800">{{ $menus->total() }}</strong> menu</span>
            @if($search !== '' || $category !== 'all' || $subcategory !== 'all' || $minPrice || $maxPrice || $sort !== 'default')
                <a href="{{ url('/menu') }}" class="text-primary font-semibold hover:underline">Reset Filter</a>
            @endif
        </div>

        @if($menus->isEmpty())
        <div class="text-center py-20 bg-white rounded-3xl border border-slate-200/70">
            <div class="w-16 h-16 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-4 text-slate-300">
                <i class="fa-solid fa-utensils text-2xl"></i>
            </div>
            <h2 class="text-lg font-bold text-slate-800 mb-1">Menu tidak ditemukan</h2>
            <p class="text-slate-500 text-xs sm:text-sm">Coba ubah kata kunci pencarian atau pilih kategori lain.</p>
        </div>
        @else
        <!-- Grid Kartu Menu Bersih & Modern -->
        <div class="grid grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-6" id="menu-container">
            @foreach($menus as $menu)
            <div class="menu-card bg-white rounded-2xl overflow-hidden border border-slate-200/70 shadow-[0_2px_12px_rgba(15,23,42,0.03)] hover:shadow-[0_12px_28px_rgba(15,23,42,0.07)] hover:border-slate-300/80 transition-all duration-300">
                <a href="{{ url('/menu/' . $menu->id) }}" class="flex flex-col group h-full">
                    <div class="relative aspect-[4/3] overflow-hidden bg-slate-100">
                        <img src="{{ $menu->image ?: '/images/menu_extracted/page37_img03_333x333.jpeg' }}" alt="{{ $menu->name }}"
                             class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105"
                             loading="lazy">
                        <span class="hidden sm:inline-block absolute top-2.5 left-2.5 bg-white/90 backdrop-blur-sm text-slate-700 font-semibold py-0.5 px-2.5 rounded-full text-[10px] shadow-sm">
                            {{ $menu->menuCategory->name ?? ($menu->category === 'snack' ? 'Snack' : 'Makanan') }}
                        </span>
                    </div>

                    <div class="p-3 sm:p-5 flex-grow flex flex-col justify-between bg-white">
                        <div class="mb-2.5 sm:mb-3">
                            <span class="sm:hidden block text-[10px] font-medium text-slate-400 mb-0.5 truncate">
                                {{ $menu->menuCategory->name ?? ($menu->category === 'snack' ? 'Snack' : 'Makanan') }}
                            </span>
                            <h3 class="text-[13px] sm:text-base font-serif font-bold text-slate-900 mb-1 group-hover:text-primary transition-colors line-clamp-2 leading-snug">
                                {{ $menu->name }}
                            </h3>
                            <p class="text-slate-400 text-[11px] leading-relaxed line-clamp-1 hidden sm:block">
                                {{ $menu->description }}
                            </p>
                        </div>

                        <div class="flex items-center justify-between pt-2.5 sm:pt-3 border-t border-slate-100 gap-2">
                            <span class="text-xs sm:text-base font-bold text-slate-900 tabular-nums">
                                Rp {{ number_format($menu->price, 0, ',', '.') }}
                            </span>
                            <button type="button"
                                onclick="event.preventDefault(); event.stopPropagation(); addToCartHandler(event, {{ $menu->id }}, '{{ addslashes($menu->name) }}', {{ $menu->price }})"
                                class="!min-h-0 !min-w-0 w-8 h-8 sm:w-auto sm:h-auto bg-amber-50 hover:bg-primary text-primary hover:text-white font-bold sm:py-1.5 sm:px-3.5 rounded-full transition-all active:scale-95 text-[11px] sm:text-xs flex items-center justify-center gap-1 shrink-0"
                                aria-label="Tambah {{ $menu->name }}">
                                <i class="fa-solid fa-plus text-[10px]"></i>
                                <span class="hidden sm:inline">Tambah</span>
                            </button>
                        </div>
                    </div>
                </a>
            </div>
            @endforeach
        </div>

        <!-- Pagination -->
        <div class="mt-8">
            {{ $menus->onEachSide(1)->links('vendor.pagination.simple-clean') }}
        </div>
        @endif

        <!-- CTA -->
        <div class="mt-12 text-center">
            <a href="{{ url('/checkout') }}" class="inline-flex items-center justify-center gap-2.5 bg-slate-900 hover:bg-slate-800 text-white font-semibold py-3.5 px-8 rounded-full transition-all shadow-sm text-xs sm:text-sm">
                <span>Lanjut ke Keranjang &amp; Checkout</span>
                <i class="fa-solid fa-arrow-right text-amber-400 text-xs"></i>
            </a>
        </div>
    </div>
</section>
@endsection
