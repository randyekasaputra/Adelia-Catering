@extends('admin.layout')
@section('content')

<!-- Header Halaman -->
<div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-6">
    <div>
        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-orange-100 text-orange-800 mb-1">
            <i class="fa-solid fa-scale-balanced text-[10px]"></i> Weighted Sum Model (WSM)
        </span>
        <h1 class="text-2xl lg:text-3xl font-bold text-slate-800 tracking-tight">Bobot &amp; Popularitas Menu (WSM)</h1>
        <p class="text-slate-500 mt-1 text-xs sm:text-sm font-medium">Tingkat 1: Popularitas (<span class="font-mono">P<sub>i</sub> = 100 &times; [&alpha;&middot;(Q<sub>i</sub>/Q<sub>max</sub>) + &beta;&middot;(F<sub>i</sub>/F<sub>max</sub>)]</span>) &bull; Tingkat 2: Utilitas WSM (<span class="font-mono font-bold text-orange-600">U<sub>i</sub> = w₁&middot;R<sub>pop</sub> + w₂&middot;R<sub>laba</sub></span>).</p>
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

<!-- Panel Konfigurasi Bobot & Hitung Ulang -->
<div class="bg-white p-5 rounded-2xl border border-slate-200/60 shadow-sm mb-6">
    <form action="/admin/weights/recalculate" method="POST" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-4 items-end">
        @csrf
        <div class="lg:col-span-2">
            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1.5">Bobot Volume (&alpha;)</label>
            <input type="number" name="alpha_volume" id="alphaInput" value="0.60" min="0" max="1" step="0.05"
                oninput="document.getElementById('betaInput').value = Math.max(0, (1 - parseFloat(this.value || 0)).toFixed(2))"
                class="w-full px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50 font-bold text-slate-800 text-sm outline-none focus:bg-white focus:border-orange-500">
        </div>
        <div class="lg:col-span-2">
            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1.5">Bobot Frekuensi (&beta;)</label>
            <input type="number" name="beta_frequency" id="betaInput" value="0.40" min="0" max="1" step="0.05"
                oninput="document.getElementById('alphaInput').value = Math.max(0, (1 - parseFloat(this.value || 0)).toFixed(2))"
                class="w-full px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50 font-bold text-slate-800 text-sm outline-none focus:bg-white focus:border-orange-500">
        </div>
        <div class="lg:col-span-2">
            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1.5">WSM Popularitas (w₁)</label>
            <input type="number" name="w_popularity" id="w1Input" value="0.55" min="0" max="1" step="0.05"
                oninput="document.getElementById('w2Input').value = Math.max(0, (1 - parseFloat(this.value || 0)).toFixed(2))"
                class="w-full px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50 font-bold text-slate-800 text-sm outline-none focus:bg-white focus:border-orange-500">
        </div>
        <div class="lg:col-span-2">
            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1.5">WSM Keuntungan (w₂)</label>
            <input type="number" name="w_profit" id="w2Input" value="0.45" min="0" max="1" step="0.05"
                oninput="document.getElementById('w1Input').value = Math.max(0, (1 - parseFloat(this.value || 0)).toFixed(2))"
                class="w-full px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50 font-bold text-slate-800 text-sm outline-none focus:bg-white focus:border-orange-500">
        </div>
        <div class="sm:col-span-2 lg:col-span-4">
            <button type="submit" class="w-full bg-orange-600 hover:bg-orange-700 text-white font-bold py-2.5 px-5 rounded-xl shadow-sm text-xs sm:text-sm flex items-center justify-center gap-2 transition">
                <i class="fa-solid fa-arrows-rotate"></i>
                <span>Hitung Ulang WSM (Snack &amp; Nasi Box)</span>
            </button>
        </div>
    </form>
    <div class="mt-3 pt-3 border-t border-slate-100 flex flex-wrap gap-4 text-xs text-slate-500">
        <span>Rata-rata Popularitas: <strong class="text-slate-800">{{ $avgPopularity }}</strong></span>
        <span>Rata-rata Utilitas Gabungan: <strong class="text-orange-600">{{ $avgUtility }}</strong></span>
        <span>Terakhir dikalkulasi: <strong class="text-slate-700">{{ $lastCalculated ? \Carbon\Carbon::parse($lastCalculated)->diffForHumans() : 'Belum pernah' }}</strong></span>
    </div>
</div>

<!-- Filter & Urutkan -->
<div class="flex flex-wrap items-center justify-between gap-3 mb-4">
    <form method="GET" action="/admin/weights" class="flex flex-wrap gap-2">
        <select name="component" onchange="this.form.submit()" class="px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-700 outline-none">
            <option value="all" {{ $selectedComponent === 'all' ? 'selected' : '' }}>Semua Kategori</option>
            <option value="karbohidrat" {{ $selectedComponent === 'karbohidrat' ? 'selected' : '' }}>🍚 Karbohidrat</option>
            <option value="lauk_utama" {{ $selectedComponent === 'lauk_utama' ? 'selected' : '' }}>🍗 Lauk Utama</option>
            <option value="lauk_pendamping" {{ $selectedComponent === 'lauk_pendamping' ? 'selected' : '' }}>🍳 Pendamping</option>
            <option value="sayur" {{ $selectedComponent === 'sayur' ? 'selected' : '' }}>🥗 Sayuran</option>
            <option value="snack" {{ $selectedComponent === 'snack' ? 'selected' : '' }}>🥐 Snack / Kue</option>
        </select>

        <select name="sort" onchange="this.form.submit()" class="px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-700 outline-none">
            <option value="utility" {{ $sortBy === 'utility' ? 'selected' : '' }}>Urutkan: Nilai Utilitas Tertinggi</option>
            <option value="popularity" {{ $sortBy === 'popularity' ? 'selected' : '' }}>Urutkan: Popularitas Tertinggi</option>
            <option value="profit" {{ $sortBy === 'profit' ? 'selected' : '' }}>Urutkan: Keuntungan HPP Tertinggi</option>
        </select>
    </form>
</div>

<!-- Tabel Nilai Utilitas Menu -->
<div class="bg-white rounded-2xl border border-slate-200/60 shadow-sm overflow-hidden mb-8">
    <div class="overflow-x-auto">
        <table class="w-full text-left whitespace-nowrap">
            <thead class="bg-slate-50 border-b border-slate-100 text-slate-500 text-[10px] sm:text-xs font-semibold uppercase tracking-wider">
                <tr>
                    <th class="px-5 py-3.5">Menu</th>
                    <th class="px-5 py-3.5">Kategori</th>
                    <th class="px-5 py-3.5 text-center">Terjual (Qty / Trans)</th>
                    <th class="px-5 py-3.5 text-center">Popularitas (P̂)</th>
                    <th class="px-5 py-3.5 text-right">Keuntungan (Laba)</th>
                    <th class="px-5 py-3.5 text-center">Skor Laba (Π̂)</th>
                    <th class="px-5 py-3.5 text-center">Nilai Utilitas (u<sub>ij</sub>)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs sm:text-sm text-slate-700">
                @forelse($menus as $m)
                @php
                    $w = $m->weight;
                    $profitScorePct = $w && isset($w->profit_score) ? round($w->profit_score * 100, 1) : '-';
                @endphp
                <tr class="hover:bg-slate-50/50 transition">
                    <td class="px-5 py-3.5 font-bold text-slate-800">{{ $m->name }}</td>
                    <td class="px-5 py-3.5">
                        <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 text-slate-600 capitalize">
                            {{ str_replace('_', ' ', $m->component_type ?? '-') }}
                        </span>
                    </td>
                    <td class="px-5 py-3.5 text-center text-slate-500">
                        {{ $w ? number_format($w->total_qty_sold) . ' porsi (' . $w->total_transactions . 'x)' : 'Default' }}
                    </td>
                    <td class="px-5 py-3.5 text-center font-semibold text-amber-700">
                        {{ number_format($m->popularity_score ?? 0, 1) }}
                    </td>
                    <td class="px-5 py-3.5 text-right font-semibold text-emerald-600">
                        +Rp {{ number_format($m->profit, 0, ',', '.') }}
                    </td>
                    <td class="px-5 py-3.5 text-center font-semibold text-indigo-600">
                        {{ $profitScorePct }}
                    </td>
                    <td class="px-5 py-3.5 text-center">
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg font-bold text-xs bg-orange-50 text-orange-700 border border-orange-200/70">
                            ⭐ {{ number_format($m->effective_utility, 2) }}
                        </span>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="px-5 py-10 text-center text-slate-400">Belum ada data bobot menu.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
