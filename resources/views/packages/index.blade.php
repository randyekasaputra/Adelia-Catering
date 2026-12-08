@extends('layouts.app')

@section('content')
<section class="py-6 sm:py-14 bg-[#fafaf9] min-h-screen">
    <div class="container mx-auto px-4 sm:px-6 lg:px-8 max-w-6xl">

        <!-- Header Minimalis (Mobile-Friendly) -->
        <div class="max-w-2xl mx-auto text-center mb-5 sm:mb-8">
            <span class="inline-flex items-center gap-1.5 text-[10px] sm:text-[11px] font-bold tracking-widest uppercase text-primary mb-1.5 sm:mb-2">
                Smart Optimizer
            </span>
            <h1 class="text-2xl sm:text-4xl font-serif font-bold text-slate-900 tracking-tight mb-1.5 sm:mb-2.5">
                Paket Menu Katering
            </h1>
            <p class="hidden sm:block text-slate-500 text-sm sm:text-base leading-relaxed">
                Pilih layanan <strong>Smart Snack Optimizer</strong> atau <strong>Smart Nasi Box Optimizer</strong>. Sistem meracik kombinasi terbaik tanpa melebihi anggaran.
            </p>
        </div>

        <!-- Switch Layanan Utama: Nasi Box Optimizer vs Snack Optimizer -->
        <div class="max-w-md mx-auto mb-5 sm:mb-6 bg-white p-1 rounded-2xl border border-slate-200/80 shadow-sm grid grid-cols-2 gap-1">
            <button type="button" id="service-tab-nasibox" onclick="switchServiceType('nasi_box')"
                class="!min-h-0 py-2.5 px-3 sm:px-4 rounded-xl text-xs sm:text-sm font-bold transition-all bg-slate-900 text-white shadow-sm flex items-center justify-center gap-1.5">
                <i class="fa-solid fa-bowl-food text-[11px] sm:text-xs"></i> <span>Nasi Box</span>
            </button>
            <button type="button" id="service-tab-snack" onclick="switchServiceType('snack')"
                class="!min-h-0 py-2.5 px-3 sm:px-4 rounded-xl text-xs sm:text-sm font-bold transition-all text-slate-600 hover:bg-slate-50 flex items-center justify-center gap-1.5">
                <i class="fa-solid fa-cookie-bite text-[11px] sm:text-xs"></i> <span>Snack Box</span>
            </button>
        </div>

        <!-- ============================================================ -->
        <!-- SMART PACKAGE GENERATOR (RESPONSIVE MOBILE + DESKTOP BENTO) -->
        <!-- ============================================================ -->
        <div class="bg-white rounded-2xl sm:rounded-3xl border border-slate-200/80 shadow-[0_6px_30px_rgba(15,23,42,0.05)] p-4 sm:p-7 lg:p-8 mb-12 sm:mb-16">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-stretch">

                <!-- KOLOM KIRI: KONTROL ANGGARAN & KATEGORI -->
                <div class="lg:col-span-5 flex flex-col justify-between space-y-5 lg:pr-7 lg:border-r lg:border-slate-100 pb-6 lg:pb-0 border-b lg:border-b-0 border-slate-100">
                    <!-- Switch Mode Anggaran: Per Porsi vs Total Anggaran & Jumlah Box -->
                    <div class="bg-slate-100/90 p-1 rounded-xl grid grid-cols-2 gap-1">
                        <button type="button" id="tab-mode-portion" onclick="switchBudgetMode('per_portion')"
                            class="py-2 px-3 rounded-lg text-xs font-bold transition-all bg-white text-slate-900 shadow-sm">
                            <i class="fa-solid fa-box mr-1 text-primary"></i> Per Box / Porsi
                        </button>
                        <button type="button" id="tab-mode-total" onclick="switchBudgetMode('total')"
                            class="py-2 px-3 rounded-lg text-xs font-bold transition-all text-slate-500 hover:text-slate-800">
                            <i class="fa-solid fa-boxes-stacked mr-1"></i> Total Anggaran
                        </button>
                    </div>

                    <!-- PANEL MODE 1: PER PORSI / BOX -->
                    <div id="panel-mode-portion">
                        <div class="flex items-baseline justify-between mb-2">
                            <label for="budget-input" class="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-slate-500">
                                Anggaran / Porsi
                            </label>
                            <span id="budget-display" class="text-xl sm:text-2xl font-serif font-bold text-slate-900">
                                Rp 25.000
                            </span>
                        </div>

                        <!-- Input Ketik Nominal Langsung -->
                        <div class="relative mb-3">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none font-bold text-slate-400 text-xs sm:text-sm">Rp</span>
                            <input type="number" id="budget-input" min="5000" max="100000" step="500" value="25000"
                                class="w-full pl-10 pr-20 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:ring-2 focus:ring-primary/20 focus:border-primary text-sm font-bold text-slate-900 outline-none transition"
                                placeholder="Ketik budget, misal: 25000">
                            <span class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-[11px] font-medium text-slate-400">/ porsi</span>
                        </div>

                        <input type="range" id="budget-slider" min="5000" max="50000" step="1000" value="25000"
                            class="w-full h-2.5 bg-slate-100 rounded-lg appearance-none cursor-pointer accent-primary focus:outline-none">

                        <!-- Preset Chips: Horizontal swipeable 1 baris di Mobile (shrink-0), flex wrap di Desktop -->
                        <div class="flex sm:flex-wrap items-center gap-1.5 sm:gap-2 mt-3 overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                            @foreach([10000 => '10rb', 15000 => '15rb', 20000 => '20rb', 25000 => '25rb', 30000 => '30rb', 35000 => '35rb'] as $val => $lbl)
                            <button type="button" onclick="setBudget({{ $val }}, true, this)"
                                class="preset-btn shrink-0 whitespace-nowrap px-3.5 sm:px-3 py-1.5 rounded-full text-xs font-semibold transition-all text-center {{ $val === 25000 ? 'bg-slate-900 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                                {{ $lbl }}
                            </button>
                            @endforeach
                        </div>
                    </div>

                    <!-- PANEL MODE 2: TOTAL ANGGARAN & JUMLAH BOX -->
                    <div id="panel-mode-total" class="hidden space-y-4">
                        <div>
                            <div class="flex items-baseline justify-between mb-1.5">
                                <label for="total-budget-input" class="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-slate-500">
                                    Total Anggaran Acara
                                </label>
                                <span id="total-budget-display" class="text-base sm:text-lg font-serif font-bold text-slate-900">
                                    Rp 5.000.000
                                </span>
                            </div>
                            <div class="relative mb-2">
                                <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none font-bold text-slate-400 text-xs sm:text-sm">Rp</span>
                                <input type="number" id="total-budget-input" min="5000" max="500000000" step="50000" value="5000000"
                                    class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:ring-2 focus:ring-primary/20 focus:border-primary text-sm font-bold text-slate-900 outline-none transition"
                                    placeholder="Misal: 5000000">
                            </div>
                            <div class="grid grid-cols-4 gap-1.5">
                                @foreach([1000000 => '1 Jt', 2500000 => '2,5 Jt', 5000000 => '5 Jt', 10000000 => '10 Jt'] as $tVal => $tLbl)
                                <button type="button" onclick="setTotalBudget({{ $tVal }}, this)"
                                    class="total-preset-btn px-2 py-1.5 rounded-lg text-[11px] font-semibold transition text-center {{ $tVal === 5000000 ? 'bg-slate-900 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                                    {{ $tLbl }}
                                </button>
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <div class="flex items-baseline justify-between mb-1.5">
                                <label for="portions-input" class="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-slate-500">
                                    Jumlah Box / Porsi
                                </label>
                                <span class="text-[11px] text-slate-400">Maks 5.000 box</span>
                            </div>
                            <div class="relative mb-2">
                                <input type="number" id="portions-input" min="1" max="5000" step="1" value="100"
                                    class="w-full pl-3.5 pr-16 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:ring-2 focus:ring-primary/20 focus:border-primary text-sm font-bold text-slate-900 outline-none transition"
                                    placeholder="Misal: 100">
                                <span class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-[11px] font-medium text-slate-400">box</span>
                            </div>
                            <div class="grid grid-cols-4 gap-1.5">
                                @foreach([30 => '30 box', 50 => '50 box', 100 => '100 box', 200 => '200 box'] as $pVal => $pLbl)
                                <button type="button" onclick="setPortions({{ $pVal }}, this)"
                                    class="portions-preset-btn px-2 py-1.5 rounded-lg text-[11px] font-semibold transition text-center {{ $pVal === 100 ? 'bg-slate-900 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                                    {{ $pLbl }}
                                </button>
                                @endforeach
                            </div>
                        </div>

                        <!-- Live Info: Setara Per Box -->
                        <div id="per-box-preview-box" class="bg-amber-50/80 border border-amber-200/70 rounded-xl px-3.5 py-2.5 flex items-center justify-between text-xs">
                            <span class="text-amber-900 font-medium">Estimasi budget / box:</span>
                            <span id="per-box-preview-val" class="font-bold text-primary text-sm">Rp 50.000</span>
                        </div>
                    </div>

                    <!-- Toggle Opsi Lanjutan di Mobile agar tampilan tidak ramai -->
                    <button type="button" onclick="document.getElementById('mobile-optimizer-options').classList.toggle('hidden')"
                        class="sm:hidden !min-h-0 w-full flex items-center justify-between px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 text-xs font-semibold text-slate-700">
                        <span class="flex items-center gap-2">
                            <i class="fa-solid fa-sliders text-primary text-[11px]"></i>
                            Atur Komponen &amp; Preferensi Lauk
                        </span>
                        <i class="fa-solid fa-chevron-down text-[10px] text-slate-400"></i>
                    </button>

                    <div id="mobile-optimizer-options" class="hidden sm:block space-y-5">
                        <!-- Mode Snack Box (khusus tab Snack Box) -->
                        <div id="snack-mode-panel" class="hidden">
                            <label for="snack-model-select" class="block text-[11px] sm:text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">
                                Model Optimasi Snack Box
                            </label>
                            <select id="snack-model-select"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:ring-2 focus:ring-primary/20 focus:border-primary text-xs sm:text-sm outline-none font-medium text-slate-700 transition">
                                <option value="smckp_standard">SMCKP Standar (Maks 1 per Kategori)</option>
                                <option value="bounded_qty">Kuantitas Berulang (Bounded Qty)</option>
                            </select>
                        </div>

                        <!-- Kategori Opsional (SMCKP) -->
                        <div id="nasi-box-categories-panel">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-[11px] sm:text-xs font-bold uppercase tracking-wider text-slate-500">
                                    Komponen Menu
                                </span>
                                <span class="text-[11px] text-slate-400">Opsional</span>
                            </div>
                            <div class="grid grid-cols-2 sm:flex sm:flex-wrap gap-2">
                                @php
                                    $catOptions = [
                                        'karbohidrat'     => ['label' => 'Karbohidrat'],
                                        'lauk_utama'      => ['label' => 'Lauk Utama'],
                                        'lauk_pendamping' => ['label' => 'Pendamping'],
                                        'sayur'           => ['label' => 'Sayuran'],
                                        'snack'           => ['label' => 'Snack / Kue'],
                                    ];
                                @endphp
                                @foreach($catOptions as $key => $opt)
                                <label class="cursor-pointer select-none {{ $key === 'snack' ? 'col-span-2 sm:col-span-1' : '' }}">
                                    <input type="checkbox" name="cust_smckp_cat" value="{{ $key }}" checked class="peer sr-only">
                                    <span class="flex sm:inline-flex items-center justify-center sm:justify-start px-3 py-2 sm:py-1.5 rounded-xl text-xs font-semibold border border-slate-200 bg-white text-slate-500 transition-all
                                        peer-checked:bg-amber-50 peer-checked:border-primary/40 peer-checked:text-slate-900">
                                        <span>{{ $opt['label'] }}</span>
                                    </span>
                                </label>
                                @endforeach
                            </div>
                        </div>

                        <!-- Preferensi Lauk -->
                        <div>
                            <label for="preference-select" class="block text-[11px] sm:text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">
                                Preferensi Lauk Utama
                            </label>
                            <select id="preference-select"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70 focus:bg-white focus:ring-2 focus:ring-primary/20 focus:border-primary text-xs sm:text-sm outline-none font-medium text-slate-700 transition">
                                <option value="all">Semua Rekomendasi Terbaik</option>
                                <option value="ayam">Olahan Ayam (Bakar / Katsu / Goreng)</option>
                                <option value="daging">Olahan Daging Sapi / Rendang</option>
                                <option value="ikan">Olahan Ikan / Bandeng Presto</option>
                            </select>
                        </div>
                    </div>

                    <!-- Tombol Eksekusi -->
                    <button type="button" id="btn-run-optimizer" onclick="runOptimization(true)"
                        class="w-full bg-primary hover:bg-amber-700 active:scale-[0.99] text-white font-bold py-3.5 px-6 rounded-xl shadow-sm transition-all flex items-center justify-center gap-2 text-sm">
                        <i class="fa-solid fa-sparkles"></i>
                        <span id="btn-optimizer-text">Optimalkan Paket Sekarang</span>
                    </button>
                </div>

                <!-- KOLOM KANAN: HASIL OPTIMASI -->
                <div class="lg:col-span-7 flex flex-col justify-between" id="optimizer-result-anchor">
                    <!-- Loading State -->
                    <div id="optimizer-loading" class="hidden py-20 text-center">
                        <div class="w-10 h-10 border-4 border-amber-200 border-t-primary rounded-full animate-spin mx-auto mb-3"></div>
                        <p class="text-sm font-bold text-slate-800">Menghitung kombinasi optimal...</p>
                        <p class="text-xs text-slate-400 mt-1">Dynamic Programming (SMCKP)</p>
                    </div>

                    <!-- Result Card -->
                    <div id="optimizer-card" class="flex-1 flex flex-col justify-between space-y-5">
                        <!-- Top Bar Harga & Sisa Budget -->
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3.5 pb-4 border-b border-slate-100">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 mb-1.5 flex-wrap">
                                    <span class="inline-flex items-center gap-1 text-[10px] sm:text-[11px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200/60 px-2.5 py-0.5 rounded-full">
                                        <i class="fa-solid fa-check text-[9px]"></i> Solusi Optimal
                                    </span>
                                    <span id="res-badge-savings" class="text-[10px] sm:text-[11px] font-semibold text-slate-600 bg-slate-100 px-2.5 py-0.5 rounded-full">
                                        Sisa Rp 500
                                    </span>
                                </div>
                                <h2 id="res-package-name" class="text-lg sm:text-xl font-serif font-bold text-slate-900 truncate">
                                    Rekomendasi Paket Cerdas
                                </h2>
                            </div>

                            <div class="shrink-0 bg-amber-50/70 sm:bg-amber-50/50 border border-amber-200/60 px-4 py-2.5 rounded-2xl flex sm:flex-col items-center sm:items-end justify-between gap-2 sm:gap-0">
                                <span id="res-price-label" class="text-[11px] font-medium text-slate-500">Total per porsi</span>
                                <div class="text-right">
                                    <span id="res-total-price" class="text-xl sm:text-2xl font-serif font-bold text-primary leading-tight block">
                                        Rp 24.500
                                    </span>
                                    <span id="res-event-total-sub" class="hidden text-[11px] font-semibold text-slate-600 mt-0.5"></span>
                                </div>
                            </div>
                        </div>

                        <!-- Grid Komponen Minimalis (Otomatis menyesuaikan mode SMCKP 5-hidangan atau Snack Box) -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 sm:gap-3" id="res-items-grid">
                        </div>

                        <!-- Bottom Metrics & CTA -->
                        <div class="pt-3 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div class="hidden sm:flex items-center gap-5 text-left text-xs text-slate-500">
                                <div>
                                    <span class="block text-[10px] uppercase font-semibold text-slate-400">Utilitas</span>
                                    <span id="res-popularity" class="font-bold text-slate-800">⭐ 95.5</span>
                                </div>
                                <div class="h-6 w-px bg-slate-200"></div>
                                <div>
                                    <span class="block text-[10px] uppercase font-semibold text-slate-400">Energi</span>
                                    <span id="res-calories" class="font-bold text-slate-800">~680 kkal</span>
                                </div>
                                <div class="h-6 w-px bg-slate-200"></div>
                                <div>
                                    <span class="block text-[10px] uppercase font-semibold text-slate-400">Kecepatan</span>
                                    <span id="res-exec-time" class="font-bold text-slate-800">1.5 ms</span>
                                </div>
                            </div>

                            <button type="button" onclick="addOptimizedPackageToCart()"
                                class="w-full sm:w-auto bg-slate-900 hover:bg-slate-800 active:scale-[0.98] text-white font-bold py-3.5 sm:py-3 px-6 rounded-xl transition-all flex items-center justify-center gap-2 text-sm shrink-0">
                                <i class="fa-solid fa-cart-plus"></i>
                                <span id="btn-order-optimized-text">Pesan Paket Ini</span>
                            </button>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        <!-- ============================================================ -->
        <!-- KATALOG PAKET UNGGULAN (KARTU SIMPLE & CLEAN) -->
        <!-- ============================================================ -->
        <div>
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-2 mb-5 sm:mb-8">
                <div>
                    <h2 class="text-xl sm:text-3xl font-serif font-bold text-slate-900">Paket Unggulan Siap Pesan</h2>
                    <p class="text-slate-500 text-xs sm:text-sm mt-1">Pilihan paket favorit pelanggan Adelia Catering yang paling sering dipesan.</p>
                </div>
                @if($packages->count() > 0)
                <span class="self-start sm:self-auto text-xs font-semibold text-slate-500 bg-white border border-slate-200 px-3 py-1 rounded-full">
                    {{ $packages->count() }} Paket Tersedia
                </span>
                @endif
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5 sm:gap-6">
                @forelse($packages as $pkg)
                <div class="group bg-white rounded-2xl sm:rounded-3xl overflow-hidden border border-slate-200/80 shadow-sm hover:shadow-md transition-all duration-300 flex flex-col justify-between">
                    <div>
                        <a href="{{ url('/packages/' . $pkg->slug) }}" class="block relative h-40 sm:h-48 overflow-hidden bg-slate-100">
                            <img src="{{ $pkg->image ?: '/images/menu_extracted/page35_img03_450x800.jpeg' }}"
                                alt="{{ $pkg->name }}"
                                class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                            <div class="hidden sm:inline-flex items-center absolute top-3 left-3 bg-white/95 backdrop-blur text-slate-800 text-[10px] font-bold px-2.5 py-1 rounded-full shadow-sm">
                                <i class="fa-solid fa-crown text-amber-500 mr-1"></i> Favorit
                            </div>
                            <div class="absolute bottom-2.5 right-2.5 sm:bottom-3 sm:right-3 bg-slate-900/85 backdrop-blur text-white text-xs sm:text-sm font-bold px-3 py-1 rounded-full sm:rounded-xl tabular-nums">
                                Rp {{ number_format($pkg->price, 0, ',', '.') }}
                            </div>
                        </a>

                        <div class="p-4 sm:p-5">
                            <a href="{{ url('/packages/' . $pkg->slug) }}" class="block !min-h-0">
                                <h3 class="font-serif font-bold text-base sm:text-lg text-slate-900 group-hover:text-primary transition-colors mb-1">
                                    {{ $pkg->name }}
                                </h3>
                            </a>
                            <p class="text-xs text-slate-500 line-clamp-2 mb-3 leading-relaxed">{{ $pkg->description }}</p>

                            <!-- Ringkasan isi paket ringkas di Mobile -->
                            @php
                                $itemNames = $pkg->items->map(fn($i) => $i->menu->name ?? 'Menu')->filter()->values();
                            @endphp
                            <p class="sm:hidden text-[11px] text-slate-500 bg-slate-50 rounded-xl px-3 py-2 border border-slate-100 truncate">
                                <span class="font-semibold text-slate-700">Isi:</span> {{ $itemNames->take(3)->implode(', ') }}@if($itemNames->count() > 3) +{{ $itemNames->count() - 3 }} lainnya @endif
                            </p>

                            <div class="hidden sm:flex flex-wrap gap-1.5">
                                @foreach($pkg->items as $item)
                                <span class="inline-flex items-center gap-1 text-[10px] sm:text-[11px] font-medium bg-slate-100 text-slate-700 px-2 sm:px-2.5 py-1 rounded-lg">
                                    <i class="fa-solid fa-check text-[9px] text-emerald-600"></i>
                                    {{ $item->menu->name ?? 'Menu' }}
                                </span>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div class="px-4 sm:px-5 pb-4 sm:pb-5 pt-3 border-t border-slate-100 flex items-center gap-2">
                        <button type="button" onclick="addFixedPackageToCart({{ $pkg->id }}, '{{ addslashes($pkg->name) }}', {{ $pkg->price }})"
                            class="flex-1 bg-amber-50 hover:bg-primary text-primary hover:text-white font-bold py-2.5 px-4 rounded-xl transition-all flex items-center justify-center gap-2 text-xs sm:text-sm">
                            <i class="fa-solid fa-basket-shopping"></i>
                            <span>Pilih Paket</span>
                        </button>
                        <a href="{{ url('/packages/' . $pkg->slug) }}"
                            class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-600 hover:text-slate-900 hover:bg-slate-50 text-xs font-semibold transition flex items-center justify-center"
                            title="Lihat Detail">
                            Detail
                        </a>
                    </div>
                </div>
                @empty
                <div class="col-span-full text-center py-12 bg-white rounded-3xl border border-dashed border-slate-200">
                    <p class="text-slate-500 text-sm">Belum ada paket unggulan di katalog. Gunakan Smart Optimizer di atas untuk menyusun paket Anda.</p>
                </div>
                @endforelse
            </div>
        </div>

    </div>
</section>

<!-- Toast Notification Minimalis (Aman tidak menabrak bottom tab bar & chatbot di Mobile) -->
<div id="pkg-toast" class="fixed left-4 right-4 sm:left-auto sm:right-6 bottom-24 sm:bottom-6 z-50 bg-slate-900 text-white text-xs sm:text-sm font-semibold px-4 py-3 rounded-xl shadow-lg transform translate-y-24 opacity-0 transition-all duration-300 pointer-events-none flex items-center justify-center sm:justify-start gap-2">
    <i class="fa-solid fa-circle-check text-emerald-400 shrink-0"></i>
    <span id="pkg-toast-text" class="truncate">Ditambahkan ke keranjang!</span>
</div>

<script>
    let currentOptimizedPackage = null;
    let currentBudgetMode = 'per_portion'; // 'per_portion' | 'total'
    let currentServiceType = 'nasi_box'; // 'nasi_box' | 'snack'

    const budgetSlider = document.getElementById('budget-slider');
    const budgetInput = document.getElementById('budget-input');
    const budgetDisplay = document.getElementById('budget-display');
    const totalBudgetInput = document.getElementById('total-budget-input');
    const totalBudgetDisplay = document.getElementById('total-budget-display');
    const portionsInput = document.getElementById('portions-input');

    function switchBudgetMode(mode) {
        currentBudgetMode = mode;
        const tabPortion = document.getElementById('tab-mode-portion');
        const tabTotal = document.getElementById('tab-mode-total');
        const panelPortion = document.getElementById('panel-mode-portion');
        const panelTotal = document.getElementById('panel-mode-total');

        if (mode === 'total') {
            tabTotal.className = 'py-2 px-3 rounded-lg text-xs font-bold transition-all bg-white text-slate-900 shadow-sm';
            tabPortion.className = 'py-2 px-3 rounded-lg text-xs font-bold transition-all text-slate-500 hover:text-slate-800';
            panelTotal.classList.remove('hidden');
            panelPortion.classList.add('hidden');
            updatePerBoxPreview();
        } else {
            tabPortion.className = 'py-2 px-3 rounded-lg text-xs font-bold transition-all bg-white text-slate-900 shadow-sm';
            tabTotal.className = 'py-2 px-3 rounded-lg text-xs font-bold transition-all text-slate-500 hover:text-slate-800';
            panelPortion.classList.remove('hidden');
            panelTotal.classList.add('hidden');
        }
    }

    function updatePerBoxPreview() {
        const totalB = parseInt(totalBudgetInput?.value) || 0;
        const qty = Math.max(1, parseInt(portionsInput?.value) || 1);
        const perBox = Math.floor(totalB / qty);

        if (totalBudgetDisplay) totalBudgetDisplay.innerText = formatIDR(totalB);

        const previewBox = document.getElementById('per-box-preview-box');
        const previewVal = document.getElementById('per-box-preview-val');
        if (!previewBox || !previewVal) return;

        previewVal.innerText = formatIDR(perBox);
        if (perBox < 5000 || perBox > 100000) {
            previewBox.className = 'bg-rose-50 border border-rose-200 rounded-xl px-3.5 py-2.5 flex items-center justify-between text-xs';
            previewVal.className = 'font-bold text-rose-600 text-sm';
        } else {
            previewBox.className = 'bg-amber-50/80 border border-amber-200/70 rounded-xl px-3.5 py-2.5 flex items-center justify-between text-xs';
            previewVal.className = 'font-bold text-primary text-sm';
        }
    }

    function setTotalBudget(val, clickedBtn = null) {
        if (totalBudgetInput) totalBudgetInput.value = val;
        document.querySelectorAll('.total-preset-btn').forEach(btn => {
            btn.className = 'total-preset-btn px-2 py-1.5 rounded-lg text-[11px] font-semibold transition text-center bg-slate-100 text-slate-600 hover:bg-slate-200';
        });
        if (clickedBtn) {
            clickedBtn.className = 'total-preset-btn px-2 py-1.5 rounded-lg text-[11px] font-semibold transition text-center bg-slate-900 text-white shadow-sm';
        }
        updatePerBoxPreview();
    }

    function setPortions(val, clickedBtn = null) {
        if (portionsInput) portionsInput.value = val;
        document.querySelectorAll('.portions-preset-btn').forEach(btn => {
            btn.className = 'portions-preset-btn px-2 py-1.5 rounded-lg text-[11px] font-semibold transition text-center bg-slate-100 text-slate-600 hover:bg-slate-200';
        });
        if (clickedBtn) {
            clickedBtn.className = 'portions-preset-btn px-2 py-1.5 rounded-lg text-[11px] font-semibold transition text-center bg-slate-900 text-white shadow-sm';
        }
        updatePerBoxPreview();
    }

    totalBudgetInput?.addEventListener('input', updatePerBoxPreview);
    portionsInput?.addEventListener('input', updatePerBoxPreview);

    budgetSlider.addEventListener('input', function() {
        setBudget(this.value, false, null, true);
    });

    budgetInput.addEventListener('input', function() {
        const raw = parseInt(this.value);
        if (!isNaN(raw)) {
            setBudget(raw, true, null, false);
        }
    });

    function setBudget(val, updateSlider = true, clickedBtn = null, updateInput = true) {
        val = parseInt(val) || 25000;
        if (updateSlider) budgetSlider.value = Math.min(50000, Math.max(5000, val));
        if (updateInput && budgetInput) budgetInput.value = val;
        budgetDisplay.innerText = formatIDR(val);

        document.querySelectorAll('.preset-btn').forEach(btn => {
            btn.className = 'preset-btn px-3 py-2 sm:py-1.5 rounded-xl sm:rounded-full text-xs font-semibold transition-all text-center bg-slate-100 text-slate-600 hover:bg-slate-200';
        });
        if (clickedBtn) {
            clickedBtn.className = 'preset-btn px-3 py-2 sm:py-1.5 rounded-xl sm:rounded-full text-xs font-semibold transition-all text-center bg-slate-900 text-white shadow-sm';
        }
    }

    function showPackageToast(msg) {
        const toast = document.getElementById('pkg-toast');
        document.getElementById('pkg-toast-text').innerText = msg;
        toast.classList.remove('translate-y-24', 'opacity-0');
        toast.classList.add('translate-y-0', 'opacity-100');
        setTimeout(() => {
            toast.classList.remove('translate-y-0', 'opacity-100');
            toast.classList.add('translate-y-24', 'opacity-0');
        }, 2800);
    }

    async function runOptimization(scrollOnMobile = false) {
        let payload = {};
        if (currentBudgetMode === 'total') {
            const totalBudget = parseInt(totalBudgetInput?.value);
            const portions = parseInt(portionsInput?.value);
            if (isNaN(totalBudget) || totalBudget < 5000) {
                alert('Minimal total anggaran adalah Rp 5.000.');
                totalBudgetInput?.focus();
                return;
            }
            if (isNaN(portions) || portions < 1 || portions > 5000) {
                alert('Jumlah box harus antara 1 sampai 5.000 box.');
                portionsInput?.focus();
                return;
            }
            const perBox = Math.floor(totalBudget / portions);
            if (perBox < 5000 || perBox > 100000) {
                alert(`Anggaran per box saat ini ${formatIDR(perBox)} (${portions} box dari ${formatIDR(totalBudget)}). Batas anggaran per box adalah Rp 5.000 s/d Rp 100.000.`);
                return;
            }
            payload.total_budget = totalBudget;
            payload.portions = portions;
        } else {
            let budget = parseInt(budgetInput ? budgetInput.value : budgetSlider.value);
            if (isNaN(budget) || budget < 5000) {
                alert('Minimal anggaran adalah Rp 5.000 per porsi.');
                if (budgetInput) budgetInput.focus();
                return;
            }
            if (budget > 100000) {
                budget = 100000;
                setBudget(budget, true, null, true);
            }
            payload.budget = budget;
        }

        let endpoint = '/api/packages/optimize';
        if (currentServiceType === 'snack') {
            endpoint = '/api/packages/optimize-snack';
            const snackBudget = (currentBudgetMode === 'total')
                ? Math.floor(payload.total_budget / payload.portions)
                : payload.budget;
            payload = {
                budget: snackBudget,
                portions: payload.portions || 1,
                mode: document.getElementById('snack-model-select')?.value || 'smckp_standard'
            };
        } else {
            const preference = document.getElementById('preference-select').value;
            const selectedCategories = Array.from(document.querySelectorAll('input[name="cust_smckp_cat"]:checked')).map(el => el.value);
            if (selectedCategories.length === 0) {
                alert('Silakan pilih minimal 1 komponen menu.');
                return;
            }
            payload.preference = preference;
            payload.categories = selectedCategories;
        }

        const btn = document.getElementById('btn-run-optimizer');
        const loading = document.getElementById('optimizer-loading');
        const card = document.getElementById('optimizer-card');

        btn.disabled = true;
        document.getElementById('btn-optimizer-text').innerText = 'Mengoptimasi...';
        loading.classList.remove('hidden');
        card.classList.add('hidden');

        if (scrollOnMobile && window.innerWidth < 1024) {
            document.getElementById('optimizer-result-anchor')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '{{ csrf_token() }}';
            const response = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify(payload)
            });

            const data = await response.json();
            loading.classList.add('hidden');
            btn.disabled = false;
            document.getElementById('btn-optimizer-text').innerText = 'Optimalkan Paket Sekarang';

            if (data.success) {
                currentOptimizedPackage = data;
                renderOptimizedResult(data);
                card.classList.remove('hidden');
            } else {
                alert(data.message || 'Gagal mengoptimasi paket.');
                card.classList.remove('hidden');
            }
        } catch (err) {
            console.error(err);
            loading.classList.add('hidden');
            btn.disabled = false;
            document.getElementById('btn-optimizer-text').innerText = 'Optimalkan Paket Sekarang';
            card.classList.remove('hidden');
            alert('Terjadi kesalahan jaringan.');
        }
    }

    function renderOptimizedResult(data) {
        const isTotalMode = (data.budget_mode === 'total' && data.portions > 1);
        const priceLabelEl = document.getElementById('res-price-label');
        const eventTotalSubEl = document.getElementById('res-event-total-sub');
        const orderBtnTextEl = document.getElementById('btn-order-optimized-text');

        if (isTotalMode) {
            priceLabelEl.innerText = `Total untuk ${data.portions} box`;
            document.getElementById('res-total-price').innerText = formatIDR(data.total_event_price);
            eventTotalSubEl.innerText = `${formatIDR(data.total_price)} / box`;
            eventTotalSubEl.classList.remove('hidden');
            eventTotalSubEl.classList.add('block');
            document.getElementById('res-badge-savings').innerText = `Sisa ${formatIDR(data.total_event_remaining)} (${data.portions} box)`;
            if (orderBtnTextEl) orderBtnTextEl.innerText = `Pesan ${data.portions} Box Ini`;
        } else {
            priceLabelEl.innerText = 'Total per porsi';
            document.getElementById('res-total-price').innerText = formatIDR(data.total_price);
            eventTotalSubEl.classList.add('hidden');
            eventTotalSubEl.classList.remove('block');
            document.getElementById('res-badge-savings').innerText = `Sisa ${formatIDR(data.remaining_budget)}`;
            if (orderBtnTextEl) orderBtnTextEl.innerText = 'Pesan Paket Ini';
        }

        document.getElementById('res-popularity').innerText = `⭐ ${data.average_utility || data.average_popularity || 0}`;
        document.getElementById('res-calories').innerText = `~${data.total_calories || 0} kkal`;
        document.getElementById('res-exec-time').innerText = `${data.execution_time_ms} ms`;

        const grid = document.getElementById('res-items-grid');
        const titleEl = document.getElementById('res-package-name');
        grid.innerHTML = '';

        // Mode Khusus Snack Box (Bounded Quantity-Extended SMCKP)
        if (data.mode === 'snack_box' && Array.isArray(data.snack_box_items)) {
            const count = data.snack_box_items.length;
            const totalPcs = data.total_pcs || count;
            titleEl.innerText = `Paket Snack Box Cerdas (${count} Jenis • ${totalPcs} pcs)`;

            data.snack_box_items.forEach((item, idx) => {
                const isLastOdd = (count % 2 === 1) && (idx === count - 1);
                const imgSrc = item.image || '/images/menu_extracted/page37_img03_333x333.jpeg';
                const qty = item.qty || 1;
                const sub = item.subtotal_per_pack || (item.price * qty);
                grid.innerHTML += `
                    <div class="bg-amber-50/40 rounded-2xl p-2.5 sm:p-3 border border-amber-200/60 flex items-center gap-3 ${isLastOdd ? 'sm:col-span-2' : ''}">
                        <img src="${imgSrc}" alt="${item.name}" class="w-12 h-12 sm:w-14 sm:h-14 rounded-xl object-cover bg-white shrink-0 border border-slate-200/60">
                        <div class="min-w-0 flex-1">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-amber-700 block">Snack #${idx + 1} &bull; ${qty} pcs</span>
                            <h5 class="font-bold text-xs sm:text-sm text-slate-800 truncate">${qty}x ${item.name}</h5>
                            <span class="text-xs font-semibold text-primary tabular-nums">${formatIDR(sub)} <span class="text-[10px] text-slate-400 font-normal">(@ ${formatIDR(item.price)})</span></span>
                        </div>
                    </div>
                `;
            });
            return;
        }

        // Mode Standar SMCKP (Kombinasi Kategori Hidangan)
        titleEl.innerText = 'Rekomendasi Paket Cerdas';
        const slots = [
            { key: 'karbohidrat', label: 'Karbohidrat' },
            { key: 'lauk_utama', label: 'Lauk Utama' },
            { key: 'lauk_pendamping', label: 'Pendamping' },
            { key: 'sayur', label: 'Sayuran' },
            { key: 'snack', label: 'Snack / Kue' },
        ];

        slots.forEach((slot, idx) => {
            const item = data.items[slot.key];
            if (!item) return;
            const isSkipped = item.is_skipped === true;
            const imgSrc = item.image || '/images/menu_extracted/page37_img03_333x333.jpeg';

            grid.innerHTML += `
                <div class="bg-slate-50/70 rounded-2xl p-2.5 sm:p-3 border border-slate-100 flex items-center gap-3 transition-opacity ${idx === 4 ? 'sm:col-span-2' : ''} ${isSkipped ? 'opacity-45' : ''}">
                    <img src="${imgSrc}" alt="${slot.label}" class="w-12 h-12 sm:w-14 sm:h-14 rounded-xl object-cover bg-white shrink-0 border border-slate-200/60">
                    <div class="min-w-0 flex-1">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">${slot.label}</span>
                        <h5 class="font-bold text-xs sm:text-sm text-slate-800 truncate">${isSkipped ? 'Dilewati (Opsional)' : item.name}</h5>
                        <span class="text-xs font-semibold text-primary">${isSkipped ? 'Rp 0' : formatIDR(item.price)}</span>
                    </div>
                </div>
            `;
        });
    }

    function addOptimizedPackageToCart() {
        if (!currentOptimizedPackage) return;
        const cart = getCart();
        let pkgName = 'Paket Kustom Cerdas';
        let componentIds = [];

        if (currentOptimizedPackage.mode === 'snack_box' && Array.isArray(currentOptimizedPackage.snack_box_items)) {
            pkgName = `Paket Snack Box Cerdas (${currentOptimizedPackage.snack_box_items.length} Macam Kue)`;
            componentIds = [];
            currentOptimizedPackage.snack_box_items.forEach(s => {
                if (!s.id) return;
                const q = Math.max(1, parseInt(s.qty) || 1);
                for (let i = 0; i < q; i++) componentIds.push(s.id);
            });
        } else {
            const laukName = currentOptimizedPackage.items.lauk_utama?.is_skipped
                ? 'Kustom'
                : currentOptimizedPackage.items.lauk_utama.name;
            pkgName = `Paket Kustom Cerdas (${laukName})`;
            componentIds = Object.values(currentOptimizedPackage.items || {})
                .filter(it => it && !it.is_skipped && it.id)
                .map(it => it.id);
        }
        const pkgPrice = currentOptimizedPackage.total_price;
        const pkgQty = Math.max(1, parseInt(currentOptimizedPackage.portions) || 1);
        const fakeId = 900000 + Math.floor(Math.random() * 99999);

        cart.push({ id: fakeId, name: pkgName, price: pkgPrice, qty: pkgQty, type: 'custom_package', component_ids: componentIds });
        saveCart(cart);
        showPackageToast(pkgQty > 1 ? `"${pkgName}" (${pkgQty} box) ditambahkan ke keranjang!` : `"${pkgName}" ditambahkan ke keranjang!`);
    }

    function addFixedPackageToCart(pkgId, name, price) {
        const cart = getCart();
        const existing = cart.find(i => i.id === pkgId && i.type === 'package');
        if (existing) {
            existing.qty += 1;
        } else {
            cart.push({ id: pkgId, name: name, price: price, qty: 1, type: 'package' });
        }
        saveCart(cart);
        showPackageToast(`"${name}" ditambahkan ke keranjang!`);
    }

    function switchServiceType(svc) {
        currentServiceType = svc;
        const tabNasi = document.getElementById('service-tab-nasibox');
        const tabSnack = document.getElementById('service-tab-snack');
        const checkboxes = document.querySelectorAll('input[name="cust_smckp_cat"]');
        const snackModePanel = document.getElementById('snack-mode-panel');
        const nasiCatPanel = document.getElementById('nasi-box-categories-panel');

        if (svc === 'snack') {
            tabSnack.className = 'py-2.5 px-4 rounded-xl text-xs sm:text-sm font-bold transition-all bg-slate-900 text-white shadow-sm flex items-center justify-center gap-2';
            tabNasi.className = 'py-2.5 px-4 rounded-xl text-xs sm:text-sm font-bold transition-all text-slate-600 hover:bg-slate-50 flex items-center justify-center gap-2';
            checkboxes.forEach(cb => { cb.checked = (cb.value === 'snack'); });
            snackModePanel?.classList.remove('hidden');
            nasiCatPanel?.classList.add('hidden');
            switchBudgetMode('per_portion');
        } else {
            tabNasi.className = 'py-2.5 px-4 rounded-xl text-xs sm:text-sm font-bold transition-all bg-slate-900 text-white shadow-sm flex items-center justify-center gap-2';
            tabSnack.className = 'py-2.5 px-4 rounded-xl text-xs sm:text-sm font-bold transition-all text-slate-600 hover:bg-slate-50 flex items-center justify-center gap-2';
            checkboxes.forEach(cb => { cb.checked = true; });
            snackModePanel?.classList.add('hidden');
            nasiCatPanel?.classList.remove('hidden');
        }
        runOptimization(false);
    }

    document.addEventListener('DOMContentLoaded', () => {
        const params = new URLSearchParams(window.location.search);
        const svc = params.get('service');
        if (svc === 'snack') {
            const sb = parseInt(params.get('snack_budget'));
            if (!isNaN(sb) && sb >= 5000) {
                setBudget(sb, true, null, true);
            }
            switchServiceType('snack');
            return;
        }
        if (svc === 'nasi_box') {
            const tb = parseInt(params.get('total_budget'));
            const pt = parseInt(params.get('portions'));
            if (!isNaN(tb) && !isNaN(pt) && tb >= 5000 && pt >= 1) {
                switchBudgetMode('total');
                setTotalBudget(tb);
                setPortions(pt);
            }
        }
        runOptimization(false);
    });
</script>
@endsection
