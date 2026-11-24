@extends('admin.layout')
@section('content')
<script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>

<!-- Header -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
    <div>
        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-orange-100 text-orange-800 mb-1">
            <i class="fa-solid fa-chart-line text-[10px]"></i> Laporan Keuangan &amp; Transaksi
        </span>
        <h1 class="text-2xl lg:text-3xl font-bold text-slate-800 tracking-tight">Statistik &amp; Laporan Penjualan</h1>
        <p class="text-slate-500 mt-1 text-xs sm:text-sm font-medium">Rekap transaksi pesanan katering berdasarkan periode tanggal dan ekspor CSV.</p>
    </div>

    <a href="/admin/reports/sales/export?start_date={{ $startDate }}&end_date={{ $endDate }}&status={{ $statusFilter }}"
       class="inline-flex items-center justify-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold px-4 py-2.5 rounded-xl shadow-sm text-xs sm:text-sm transition shrink-0">
        <i class="fa-solid fa-file-excel"></i>
        <span>Export CSV Laporan</span>
    </a>
</div>

<!-- Filter Periode -->
<div class="bg-white p-4 rounded-2xl border border-slate-200/60 shadow-sm mb-6">
    <form method="GET" action="/admin/reports/sales" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
        <div>
            <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Dari Tanggal</label>
            <input type="date" name="start_date" value="{{ $startDate }}" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold text-slate-700 outline-none">
        </div>
        <div>
            <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Sampai Tanggal</label>
            <input type="date" name="end_date" value="{{ $endDate }}" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold text-slate-700 outline-none">
        </div>
        <div>
            <label class="block text-[11px] font-bold uppercase text-slate-500 mb-1">Filter Status</label>
            <select name="status" class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs font-semibold text-slate-700 outline-none">
                <option value="valid" {{ $statusFilter === 'valid' ? 'selected' : '' }}>Transaksi Valid (Paid/Cooking/Shipping/Selesai)</option>
                <option value="all" {{ $statusFilter === 'all' ? 'selected' : '' }}>Semua Status</option>
                <option value="pending" {{ $statusFilter === 'pending' ? 'selected' : '' }}>Pending</option>
                <option value="completed" {{ $statusFilter === 'completed' ? 'selected' : '' }}>Selesai</option>
            </select>
        </div>
        <button type="submit" class="bg-slate-900 hover:bg-slate-800 text-white font-bold py-2.5 px-4 rounded-xl text-xs sm:text-sm transition">
            Tampilkan Laporan
        </button>
    </form>
</div>

<!-- 4 Summary Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white p-5 rounded-2xl border border-slate-200/60 shadow-sm">
        <div class="text-[11px] font-bold uppercase text-slate-400">Jumlah Pesanan</div>
        <div class="text-2xl font-bold text-slate-800 mt-1">{{ $totalOrders }} Order</div>
    </div>
    <div class="bg-white p-5 rounded-2xl border border-slate-200/60 shadow-sm">
        <div class="text-[11px] font-bold uppercase text-slate-400">Total Nilai Pesanan</div>
        <div class="text-2xl font-bold text-slate-800 mt-1">Rp {{ number_format($totalOrderValue, 0, ',', '.') }}</div>
    </div>
    <div class="bg-slate-900 text-white p-5 rounded-2xl border border-slate-800 shadow-sm">
        <div class="text-[11px] font-bold uppercase text-slate-400">Total Terbayar / DP</div>
        <div class="text-2xl font-bold text-emerald-400 mt-1">Rp {{ number_format($totalDpPaid, 0, ',', '.') }}</div>
    </div>
    <div class="bg-white p-5 rounded-2xl border border-slate-200/60 shadow-sm">
        <div class="text-[11px] font-bold uppercase text-slate-400">Rata-rata / Transaksi</div>
        <div class="text-2xl font-bold text-orange-600 mt-1">Rp {{ number_format($avgOrderValue, 0, ',', '.') }}</div>
    </div>
</div>

<!-- Grafik & Menu Terlaris Periode -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6 mb-6">
    <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/60 shadow-sm p-5">
        <h3 class="text-sm font-bold text-slate-800 mb-3">Grafik Pemasukan Periode Terpilih</h3>
        <div id="salesPeriodChart" style="height: 240px;"></div>
    </div>

    <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/60 shadow-sm p-5">
        <h3 class="text-sm font-bold text-slate-800 mb-3">Menu Terlaris Periode Ini</h3>
        <div class="space-y-2.5">
            @forelse($topMenusPeriod as $tm)
            <div class="flex items-center justify-between text-xs py-2 border-b border-slate-100 last:border-0">
                <span class="font-bold text-slate-700 truncate max-w-[200px]">{{ $tm->menu_name }}</span>
                <div class="text-right shrink-0">
                    <span class="font-bold text-orange-600">{{ $tm->total_qty }} porsi</span>
                    <span class="text-[10px] text-slate-400 block">Rp {{ number_format($tm->total_revenue, 0, ',', '.') }}</span>
                </div>
            </div>
            @empty
            <p class="text-xs text-slate-400 py-6 text-center">Belum ada transaksi menu pada periode ini.</p>
            @endforelse
        </div>
    </div>
</div>

<!-- Tabel Detail Pesanan -->
<div class="bg-white rounded-2xl border border-slate-200/60 shadow-sm overflow-hidden mb-8">
    <div class="p-5 border-b border-slate-100 bg-slate-50/50">
        <h3 class="text-sm font-bold text-slate-800">Rincian Transaksi Pesanan</h3>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-left whitespace-nowrap">
            <thead class="bg-slate-50 border-b border-slate-100 text-slate-500 text-[10px] sm:text-xs font-semibold uppercase">
                <tr>
                    <th class="px-5 py-3.5">ID Order</th>
                    <th class="px-5 py-3.5">Tanggal</th>
                    <th class="px-5 py-3.5">Pelanggan</th>
                    <th class="px-5 py-3.5">Skema</th>
                    <th class="px-5 py-3.5">Status</th>
                    <th class="px-5 py-3.5 text-right">Total Nilai</th>
                    <th class="px-5 py-3.5 text-right">Terbayar (DP)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 text-xs text-slate-700">
                @forelse($orders as $o)
                <tr class="hover:bg-slate-50/50">
                    <td class="px-5 py-3 font-bold text-slate-800">#ORD-{{ str_pad($o->id, 4, '0', STR_PAD_LEFT) }}</td>
                    <td class="px-5 py-3 text-slate-500">{{ $o->created_at->format('d M Y H:i') }}</td>
                    <td class="px-5 py-3 font-semibold">{{ $o->customer_name }}</td>
                    <td class="px-5 py-3">{{ $o->payment_scheme }}</td>
                    <td class="px-5 py-3"><span class="px-2 py-0.5 rounded bg-slate-100 font-bold text-[10px] uppercase">{{ $o->status }}</span></td>
                    <td class="px-5 py-3 text-right font-semibold">Rp {{ number_format($o->total_amount, 0, ',', '.') }}</td>
                    <td class="px-5 py-3 text-right font-bold text-emerald-600">Rp {{ number_format($o->dp_amount, 0, ',', '.') }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="px-5 py-10 text-center text-slate-400">Tidak ada transaksi pada periode tanggal yang dipilih.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<script>
    const labels = {!! json_encode($dailyChart->keys()->values()) !!};
    const values = {!! json_encode($dailyChart->values()->values()) !!};

    if (document.querySelector('#salesPeriodChart')) {
        new ApexCharts(document.querySelector('#salesPeriodChart'), {
            series: [{ name: 'Pemasukan (Rp)', data: values }],
            chart: { type: 'bar', height: 240, fontFamily: 'Outfit, sans-serif', toolbar: { show: false } },
            colors: ['#f97316'],
            plotOptions: { bar: { borderRadius: 6, columnWidth: '45%' } },
            dataLabels: { enabled: false },
            xaxis: { categories: labels, labels: { style: { colors: '#94a3b8', fontSize: '10px' } } },
            yaxis: { labels: { style: { colors: '#94a3b8', fontSize: '10px' }, formatter: (v) => 'Rp ' + (v/1000) + 'rb' } },
            grid: { borderColor: '#f1f5f9', strokeDashArray: 4 }
        }).render();
    }
</script>
@endsection
