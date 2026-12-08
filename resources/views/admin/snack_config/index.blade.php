@extends('admin.layout')
@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold text-slate-800">Konfigurasi Smart Snack Optimizer</h1>
    <p class="text-xs sm:text-sm text-slate-500 mt-1">Atur batasan jumlah snack per paket (kosongkan jika tidak ingin membatasi).</p>
</div>

@if(session('success'))
<div class="mb-5 p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl text-sm font-semibold">{{ session('success') }}</div>
@endif

<div class="bg-white p-6 rounded-2xl border border-slate-200/60 shadow-sm max-w-2xl">
    <form action="/admin/snack-config" method="POST" class="space-y-4">
        @csrf
        <div>
            <label class="block text-xs font-bold text-slate-600 mb-1">Nama Konfigurasi</label>
            <input type="text" name="name" value="{{ $config->name ?? 'Aturan Snack Box Aktif' }}" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Minimal Total Snack / Paket (pcs)</label>
                <input type="number" name="min_total_pcs" value="{{ $config->min_total_pcs ?? '' }}" min="1" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm" placeholder="Opsional">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Maksimal Total Snack / Paket (pcs)</label>
                <input type="number" name="max_total_pcs" value="{{ $config->max_total_pcs ?? '' }}" min="1" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm" placeholder="Opsional">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Maksimal Qty per Jenis Snack (pcs)</label>
                <input type="number" name="max_qty_per_item" value="{{ $config->max_qty_per_item ?? '' }}" min="1" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm" placeholder="Opsional">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Minimal Variasi Jenis Snack</label>
                <input type="number" name="min_unique_items" value="{{ $config->min_unique_items ?? '' }}" min="1" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm" placeholder="Opsional">
            </div>
        </div>
        <button type="submit" class="bg-orange-600 hover:bg-orange-700 text-white font-bold px-6 py-2.5 rounded-xl text-sm">Simpan Konfigurasi</button>
    </form>
</div>
@endsection
