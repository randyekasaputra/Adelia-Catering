@extends('admin.layout')
@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold text-slate-800">Manajemen Kategori Katalog Menu</h1>
    <p class="text-xs sm:text-sm text-slate-500 mt-1">Kelola kategori utama dan subkategori produk (terpisah dari kelompok komponen optimasi SMCKP).</p>
</div>

@if(session('success'))
<div class="mb-5 p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl text-sm font-semibold">{{ session('success') }}</div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
    <div class="lg:col-span-4 bg-white p-5 rounded-2xl border border-slate-200/60 shadow-sm h-fit">
        <h2 class="font-bold text-slate-800 mb-4 text-sm">Tambah Kategori / Subkategori</h2>
        <form action="/admin/categories" method="POST" class="space-y-3">
            @csrf
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Nama Kategori</label>
                <input type="text" name="name" required class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm">
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Induk Kategori (Opsional)</label>
                <select name="parent_id" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm">
                    <option value="">-- Kategori Utama --</option>
                    @foreach($parents as $p)
                    <option value="{{ $p->id }}">{{ $p->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1">Jenis Layanan</label>
                <select name="service_type" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm">
                    <option value="makanan_utama">Makanan Utama</option>
                    <option value="snack">Snack &amp; Jajanan</option>
                </select>
            </div>
            <button type="submit" class="w-full bg-orange-600 hover:bg-orange-700 text-white font-bold py-2.5 rounded-xl text-sm">Simpan Kategori</button>
        </form>
    </div>

    <div class="lg:col-span-8 bg-white rounded-2xl border border-slate-200/60 shadow-sm overflow-hidden">
        <table class="w-full text-left text-xs sm:text-sm">
            <thead class="bg-slate-50 border-b border-slate-100 text-slate-500 uppercase text-[11px]">
                <tr>
                    <th class="px-4 py-3">Nama</th>
                    <th class="px-4 py-3">Induk</th>
                    <th class="px-4 py-3">Status</th>
                    <th class="px-4 py-3 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach($categories as $cat)
                <tr>
                    <td class="px-4 py-3 font-semibold text-slate-800">{{ $cat->parent_id ? '↳ ' : '' }}{{ $cat->name }}</td>
                    <td class="px-4 py-3 text-slate-500">{{ $cat->parent->name ?? 'Utama' }}</td>
                    <td class="px-4 py-3">
                        <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $cat->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' }}">
                            {{ $cat->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </td>
                    <td class="px-4 py-3 text-right">
                        <form action="/admin/categories/{{ $cat->id }}/toggle" method="POST" class="inline">
                            @csrf
                            <button type="submit" class="text-xs font-bold text-orange-600 hover:underline">
                                {{ $cat->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                            </button>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
