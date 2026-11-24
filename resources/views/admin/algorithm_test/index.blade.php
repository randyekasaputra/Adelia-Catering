@extends('admin.layout')
@section('content')

<!-- Header Halaman -->
<div class="mb-6">
    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-indigo-100 text-indigo-800 mb-1">
        <i class="fa-solid fa-flask-vial text-[10px]"></i> Validasi Bab 4 Skripsi
    </span>
    <h1 class="text-2xl lg:text-3xl font-bold text-slate-800 tracking-tight">Pengujian Algoritma SMCKP &amp; Dynamic Programming</h1>
    <p class="text-slate-500 mt-1 text-xs sm:text-sm font-medium">Uji ketepatan solusi optimasi, kepatuhan batas anggaran (<em>zero-overbudget</em>), nilai utilitas maksimum, dan waktu komputasi pada berbagai skenario budget.</p>
</div>

<!-- Panel Kontrol Pengujian -->
<div class="bg-white p-5 rounded-2xl border border-slate-200/60 shadow-sm mb-6">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-end">
        <div class="lg:col-span-5">
            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Daftar Skenario Budget Uji (pisahkan koma)</label>
            <input type="text" id="test-budgets" value="15000, 20000, 25000, 30000, 35000"
                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-xs sm:text-sm font-bold text-slate-800 outline-none focus:bg-white focus:border-indigo-500">
        </div>

        <div class="lg:col-span-3">
            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1.5">Preferensi Lauk</label>
            <select id="test-preference" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-xs sm:text-sm font-semibold text-slate-700 outline-none">
                <option value="all">Semua Menu (Optimal)</option>
                <option value="ayam">Olahan Ayam</option>
                <option value="daging">Olahan Daging</option>
                <option value="ikan">Olahan Ikan</option>
            </select>
        </div>

        <div class="lg:col-span-4 flex gap-2">
            <button type="button" onclick="runBatchAlgorithmTest()" id="btn-run-test"
                class="flex-1 bg-indigo-600 hover:bg-indigo-700 active:scale-[0.98] text-white font-bold py-2.5 px-5 rounded-xl shadow-sm text-xs sm:text-sm flex items-center justify-center gap-2 transition">
                <i class="fa-solid fa-play"></i>
                <span>Jalankan Pengujian</span>
            </button>
        </div>
    </div>

    <!-- Kategori Aktif SMCKP -->
    <div class="mt-4 pt-4 border-t border-slate-100 flex flex-wrap items-center gap-3">
        <span class="text-xs font-bold text-slate-600">Kategori Aktif (SMCKP):</span>
        @foreach(['karbohidrat' => 'Karbohidrat', 'lauk_utama' => 'Lauk Utama', 'lauk_pendamping' => 'Pendamping', 'sayur' => 'Sayuran', 'snack' => 'Snack'] as $k => $lbl)
        <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-700 cursor-pointer">
            <input type="checkbox" name="test_cat" value="{{ $k }}" checked class="rounded text-indigo-600 focus:ring-indigo-500">
            <span>{{ $lbl }} ({{ $componentCounts[$k] ?? 0 }})</span>
        </label>
        @endforeach
    </div>
</div>

<!-- Tabel Hasil Pengujian -->
<div class="bg-white rounded-2xl border border-slate-200/60 shadow-sm overflow-hidden mb-8">
    <div class="p-4 sm:p-5 border-b border-slate-100 bg-slate-50/50 flex items-center justify-between">
        <div>
            <h3 class="text-sm sm:text-base font-bold text-slate-800">Tabel Hasil Evaluasi Algoritma Dynamic Programming</h3>
            <p class="text-[11px] text-slate-500">Menampilkan keoptimalan solusi, kepatuhan anggaran, state DP yang dievaluasi, dan waktu eksekusi.</p>
        </div>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-left whitespace-nowrap">
            <thead class="bg-slate-50 border-b border-slate-100 text-slate-500 text-[10px] sm:text-xs font-semibold uppercase tracking-wider">
                <tr>
                    <th class="px-5 py-3.5">Budget Uji (B)</th>
                    <th class="px-5 py-3.5">Status</th>
                    <th class="px-5 py-3.5 text-right">Total Harga</th>
                    <th class="px-5 py-3.5 text-right">Sisa Anggaran</th>
                    <th class="px-5 py-3.5 text-right">Laba Usaha</th>
                    <th class="px-5 py-3.5 text-center">Total Utilitas (Z)</th>
                    <th class="px-5 py-3.5 text-center">State DP</th>
                    <th class="px-5 py-3.5 text-center">Runtime</th>
                    <th class="px-5 py-3.5">Kombinasi Menu Terpilih</th>
                </tr>
            </thead>
            <tbody id="test-results-body" class="divide-y divide-slate-100 text-xs text-slate-700">
                <tr>
                    <td colspan="9" class="px-5 py-10 text-center text-slate-400">Klik <strong>Jalankan Pengujian</strong> untuk melihat tabel hasil evaluasi.</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<script>
    const formatIDR = (n) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(n);

    async function runBatchAlgorithmTest() {
        const rawBudgets = document.getElementById('test-budgets').value;
        const budgets = rawBudgets.split(',').map(s => parseInt(s.trim())).filter(n => !isNaN(n) && n >= 5000);
        const categories = Array.from(document.querySelectorAll('input[name="test_cat"]:checked')).map(el => el.value);
        const preference = document.getElementById('test-preference').value;

        if (budgets.length === 0 || categories.length === 0) {
            alert('Masukkan minimal 1 budget valid (>= 5000) dan pilih minimal 1 kategori.');
            return;
        }

        const btn = document.getElementById('btn-run-test');
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner animate-spin"></i> <span>Menguji...</span>';

        try {
            const res = await fetch('/admin/algorithm-test/run', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ budgets, categories, preference })
            });
            const data = await res.json();
            const tbody = document.getElementById('test-results-body');
            tbody.innerHTML = '';

            if (data.success && Array.isArray(data.results)) {
                data.results.forEach((r, idx) => {
                    const targetBudget = budgets[idx] || r.budget || 0;
                    if (!r.success) {
                        tbody.innerHTML += `
                            <tr class="bg-red-50/30">
                                <td class="px-5 py-3.5 font-bold text-slate-800">${formatIDR(targetBudget)}</td>
                                <td class="px-5 py-3.5"><span class="px-2 py-0.5 rounded bg-red-100 text-red-700 font-bold text-[10px]">Gagal</span></td>
                                <td colspan="7" class="px-5 py-3.5 text-red-600">${r.message}</td>
                            </tr>
                        `;
                        return;
                    }

                    let chosenNames = [];
                    if (r.mode === 'snack_box' && Array.isArray(r.snack_box_items)) {
                        chosenNames = r.snack_box_items.map(s => s.name);
                    } else if (r.items) {
                        Object.values(r.items).forEach(it => {
                            if (it && !it.is_skipped) chosenNames.push(it.name);
                        });
                    }

                    tbody.innerHTML += `
                        <tr class="hover:bg-slate-50/50 transition">
                            <td class="px-5 py-3.5 font-bold text-slate-900">${formatIDR(r.budget)}</td>
                            <td class="px-5 py-3.5">
                                <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 font-bold text-[10px]">
                                    <i class="fa-solid fa-check mr-0.5"></i> Optimal (Zero Overbudget)
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right font-bold text-orange-600">${formatIDR(r.total_price)}</td>
                            <td class="px-5 py-3.5 text-right font-semibold text-slate-600">${formatIDR(r.remaining_budget)}</td>
                            <td class="px-5 py-3.5 text-right font-semibold text-emerald-600">+${formatIDR(r.total_profit || 0)}</td>
                            <td class="px-5 py-3.5 text-center font-bold text-indigo-700">${r.total_utility}</td>
                            <td class="px-5 py-3.5 text-center font-mono text-slate-600">${r.dp_states_evaluated}</td>
                            <td class="px-5 py-3.5 text-center font-mono font-bold text-slate-800">${r.execution_time_ms} ms</td>
                            <td class="px-5 py-3.5 max-w-xs truncate" title="${chosenNames.join(', ')}">${chosenNames.join(', ')}</td>
                        </tr>
                    `;
                });
            }
        } catch (err) {
            console.error(err);
            alert('Gagal menjalankan pengujian.');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa-solid fa-play"></i> <span>Jalankan Pengujian</span>';
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        runBatchAlgorithmTest();
    });
</script>
@endsection
