@extends('admin.layout')
@section('content')

<!-- Header Halaman -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800 mb-1">
            <i class="fa-solid fa-coins text-[10px]"></i> Full Costing &amp; Margin Keuntungan
        </span>
        <h1 class="text-2xl lg:text-3xl font-bold text-slate-800 tracking-tight">Biaya Produksi &amp; HPP Menu</h1>
        <p class="text-slate-500 mt-1 text-xs sm:text-sm font-medium">Kelola Harga Pokok Produksi (bahan baku, kemasan, &amp; produksi) untuk menghitung keuntungan bersih (<span class="font-mono text-emerald-700">Harga Jual &minus; HPP</span>) pada optimasi SMCKP.</p>
    </div>
</div>

@if(session('success'))
<div class="mb-5 p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl text-xs sm:text-sm font-semibold flex items-center gap-2.5">
    <i class="fa-solid fa-circle-check text-emerald-600"></i>
    <span>{{ session('success') }}</span>
</div>
@endif

@if(session('error'))
<div class="mb-5 p-4 bg-red-50 border border-red-200 text-red-800 rounded-2xl text-xs sm:text-sm font-semibold flex items-center gap-2.5">
    <i class="fa-solid fa-circle-exclamation text-red-600"></i>
    <span>{{ session('error') }}</span>
</div>
@endif

<!-- Summary Cards -->
<div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
    <div class="bg-white p-5 rounded-2xl border border-slate-200/60 shadow-sm flex items-center justify-between">
        <div>
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Menu Terdaftar</div>
            <div class="text-2xl font-bold text-slate-800 mt-1">{{ $totalMenus }} Menu</div>
            <span class="text-[11px] text-slate-500">{{ $customHppCount }} HPP tersimpan khusus</span>
        </div>
        <div class="w-11 h-11 rounded-xl bg-orange-50 text-orange-500 flex items-center justify-center"><i class="fa-solid fa-utensils"></i></div>
    </div>

    <div class="bg-white p-5 rounded-2xl border border-slate-200/60 shadow-sm flex items-center justify-between">
        <div>
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Rata-rata Laba / Porsi</div>
            <div class="text-2xl font-bold text-emerald-600 mt-1">Rp {{ number_format($avgProfit, 0, ',', '.') }}</div>
            <span class="text-[11px] text-slate-500">Harga Jual &minus; HPP</span>
        </div>
        <div class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center"><i class="fa-solid fa-sack-dollar"></i></div>
    </div>

    <div class="bg-white p-5 rounded-2xl border border-slate-200/60 shadow-sm flex items-center justify-between">
        <div>
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Rata-rata Margin Laba</div>
            <div class="text-2xl font-bold text-indigo-600 mt-1">{{ $avgMargin }}%</div>
            <span class="text-[11px] text-slate-500">Proporsi keuntungan</span>
        </div>
        <div class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center"><i class="fa-solid fa-percent"></i></div>
    </div>
</div>

<!-- Filter Bar -->
<div class="bg-white p-4 rounded-2xl border border-slate-200/60 shadow-sm mb-6 flex flex-col sm:flex-row gap-3 items-stretch sm:items-center justify-between">
    <form method="GET" action="/admin/hpp" class="flex flex-wrap items-center gap-2 flex-1">
        <select name="component" onchange="this.form.submit()" class="px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold text-slate-700 outline-none">
            <option value="all" {{ $selectedComponent === 'all' ? 'selected' : '' }}>Semua Kategori</option>
            <option value="karbohidrat" {{ $selectedComponent === 'karbohidrat' ? 'selected' : '' }}>🍚 Karbohidrat</option>
            <option value="lauk_utama" {{ $selectedComponent === 'lauk_utama' ? 'selected' : '' }}>🍗 Lauk Utama</option>
            <option value="lauk_pendamping" {{ $selectedComponent === 'lauk_pendamping' ? 'selected' : '' }}>🍳 Pendamping</option>
            <option value="sayur" {{ $selectedComponent === 'sayur' ? 'selected' : '' }}>🥗 Sayuran</option>
            <option value="snack" {{ $selectedComponent === 'snack' ? 'selected' : '' }}>🥐 Snack / Kue</option>
        </select>

        <div class="relative flex-1 min-w-[180px] max-w-xs">
            <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama menu..."
                class="w-full pl-9 pr-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs font-medium text-slate-700 outline-none focus:bg-white focus:border-orange-500">
            <i class="fa-solid fa-magnifying-glass text-slate-400 text-xs absolute left-3 top-1/2 -translate-y-1/2"></i>
        </div>

        <button type="submit" class="px-4 py-2 rounded-xl bg-slate-800 text-white text-xs font-bold hover:bg-slate-700 transition">Filter</button>
    </form>
</div>

<!-- Tabel Edit Massal HPP -->
<form action="/admin/hpp/bulk-update" method="POST">
    @csrf
    <div class="bg-white rounded-2xl border border-slate-200/60 shadow-sm overflow-hidden mb-8">
        <div class="p-4 sm:p-5 border-b border-slate-100 bg-slate-50/50 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h3 class="text-sm font-bold text-slate-800">Daftar HPP &amp; Keuntungan per Menu</h3>
                <p class="text-[11px] text-slate-500">Ubah nilai HPP langsung pada kolom input, lalu klik <strong>Simpan Semua HPP</strong>.</p>
            </div>
            <button type="submit" class="bg-orange-600 hover:bg-orange-700 active:scale-[0.98] text-white font-bold px-5 py-2.5 rounded-xl shadow-sm text-xs sm:text-sm flex items-center justify-center gap-2 transition shrink-0">
                <i class="fa-solid fa-floppy-disk"></i>
                <span>Simpan Semua HPP</span>
            </button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left whitespace-nowrap">
                <thead class="bg-slate-50 border-b border-slate-100 text-slate-500 text-[10px] sm:text-xs font-semibold uppercase tracking-wider">
                    <tr>
                        <th class="px-5 py-3.5">Nama Menu</th>
                        <th class="px-5 py-3.5">Kategori</th>
                        <th class="px-5 py-3.5 text-right">Harga Jual</th>
                        <th class="px-5 py-3.5 text-center w-44">HPP / Modal (Rp)</th>
                        <th class="px-5 py-3.5 text-right">Keuntungan (Laba)</th>
                        <th class="px-5 py-3.5 text-center">Margin (%)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs sm:text-sm text-slate-700">
                    @forelse($menus as $m)
                    <tr class="hover:bg-slate-50/50 transition">
                        <td class="px-5 py-3 font-bold text-slate-800">{{ $m->name }}</td>
                        <td class="px-5 py-3">
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 text-slate-600 capitalize">
                                {{ str_replace('_', ' ', $m->component_type ?? '-') }}
                            </span>
                        </td>
                        <td class="px-5 py-3 text-right font-semibold text-slate-800">
                            Rp {{ number_format($m->price, 0, ',', '.') }}
                        </td>
                        <td class="px-5 py-3 text-center">
                            <input type="number" name="hpp[{{ $m->id }}]" value="{{ $m->effective_hpp }}" min="0" step="100"
                                data-price="{{ $m->price }}" data-id="{{ $m->id }}"
                                oninput="recalcRowProfit(this)"
                                class="w-36 px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 focus:bg-white focus:border-orange-500 text-right font-bold text-slate-800 text-xs outline-none">
                        </td>
                        <td class="px-5 py-3 text-right font-bold text-emerald-600" id="profit-{{ $m->id }}">
                            +Rp {{ number_format($m->profit, 0, ',', '.') }}
                        </td>
                        <td class="px-5 py-3 text-center">
                            <span id="margin-{{ $m->id }}" class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700">
                                {{ $m->profit_margin_percent }}%
                            </span>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-5 py-10 text-center text-slate-400">Tidak ada menu yang cocok dengan filter.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</form>

<script>
    function recalcRowProfit(input) {
        const id = input.dataset.id;
        const price = parseInt(input.dataset.price) || 0;
        const hpp = parseInt(input.value) || 0;
        const profit = Math.max(0, price - hpp);
        const margin = price > 0 ? ((profit / price) * 100).toFixed(1) : '0.0';

        const profitEl = document.getElementById('profit-' + id);
        const marginEl = document.getElementById('margin-' + id);
        if (profitEl) profitEl.innerText = '+Rp ' + profit.toLocaleString('id-ID');
        if (marginEl) marginEl.innerText = margin + '%';
    }
</script>
@endsection
