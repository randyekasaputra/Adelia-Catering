# AUDIT PROJECT — ADELIA CATERING SMART RECOMMENDATION SYSTEM

**Tanggal Audit:** 4 Desember 2026  
**Lingkup:** Audit menyeluruh struktur proyek, konfigurasi, backend, frontend, database, algoritma, keamanan, dan pengujian (Fase 1).

---

## 1. Ringkasan Teknologi & Arsitektur Saat Ini
- **Framework Backend:** Laravel Framework `10.50.2` (`laravel/framework: ^10.10`), PHP `^8.1`
- **Database:** MySQL (konfigurasi koneksi standar Laravel di `config/database.php`)
- **Frontend:** Blade Templates + Tailwind CSS (CDN/Vite) + FontAwesome + ApexCharts (admin)
- **Payment Gateway:** Midtrans Snap (`midtrans/midtrans-php: ^2.6`) melalui `config/midtrans.php`
- **Arsitektur:** MVC Laravel + Service Layer (`app/Services/PackageOptimizerService.php`, `app/Services/PopularityCalculatorService.php`)

### Kesesuaian Arsitektur
Arsitektur Laravel + MySQL + Tailwind CSS sudah sesuai dengan konsep awal dan berjalan baik. Tidak ada alasan teknis untuk mengganti framework.

---

## 2. Status Fitur Saat Ini (Berjalan vs Belum Sesuai)

### A. Fitur yang Sudah Berjalan
1. **Halaman Pelanggan:** Beranda (`/`), Katalog Menu (`/menu`), Detail Menu (`/menu/{id}`), Paket & Smart Optimizer (`/packages`, `/packages/{slug}`), Checkout dengan Midtrans Snap (`/checkout`, `/checkout/process`), Tracking Pesanan (`/tracking`), dan Chatbot (`/api/chatbot`).
2. **Kalender Booking:** Validasi H-3 (`min_advance_days`), tanggal diblokir (`blocked_dates`), dan kuota harian (`max_orders_per_day`) di `FrontController` dan `AdminController`.
3. **Panel Admin:** Login dengan rate limiter (`AdminController::login`), Dashboard KPI & grafik, Manajemen Menu CRUD, Manajemen Pesanan + Cetak Nota Dapur (`printOrder`), Pengunjung Web (`visitor_logs`), Laporan Penjualan + Export CSV.

### B. Temuan Masalah, Celah Bisnis, & Ketidaksesuaian Master Prompt

| No | Area | Temuan Masalah | Dampak / Risiko |
|---|---|---|---|
| 1 | **Environment & Testing** | `vendor/autoload.php` tidak ditemukan/tidak lengkap sehingga `php artisan test` gagal bootstrap PHPUnit. Test baru berisi `ExampleTest` bawaan Laravel. | Tidak ada jaminan otomatis atas kebenaran WSM, SMCKP, dan DP. |
| 2 | **Data Dummy & Seeder** | `DatabaseSeeder` memanggil `MenuSeeder` (memakai `truncate()`), `HistoricalSalesSeeder` (membuat ~250 transaksi sintetis acak 2023–2025 & `truncate()`), dan `CateringPackageSeeder`. | Risiko tercampurnya data dummy dengan data aktual produksi / penghapusan data aktual jika seeder dijalankan. |
| 3 | **HPP Asumsi Persentase** | `Menu::getEffectiveHppAttribute()` dan `AdminController::storeMenu()`/`updateMenu()` otomatis mengisi HPP dengan `round(($price * 0.68) / 100) * 100` jika HPP kosong/0. | Melanggar aturan penelitian: HPP kosong tidak boleh diasumsikan sebagai % harga jual; harus `NULL` ("Belum tersedia") dan tidak menghasilkan skor laba palsu. |
| 4 | **Detail & Riwayat HPP/Harga** | Belum ada rincian komponen HPP (bahan baku, kemasan, tenaga kerja, overhead) dan belum ada tabel riwayat HPP (`menu_hpp_histories`) maupun riwayat harga (`menu_price_histories`). | Perubahan harga/HPP menimpa nilai lama sehingga perhitungan laba historis 3 tahun tidak akurat per periode. |
| 5 | **Import Transaksi Historis** | `AdminController::importHistoricalSales()` langsung insert CSV 1 tahap tanpa preview, pemetaan kolom, validasi per baris, deteksi duplikasi, maupun laporan cakupan bulan. Mode `replace` langsung memanggil `HistoricalSale::truncate()` tanpa backup. | Risiko kehilangan data aktual dan tidak memenuhi auditabilitas data penelitian 3 tahun. |
| 6 | **WSM (Weighted Sum Model)** | 1) `PopularityCalculatorService` memberi skor fallback `70.0` untuk menu tanpa transaksi.<br>2) Snack dan Nasi Box dicampur dalam satu normalisasi `maxQty`/`maxTrans`.<br>3) Laba negatif di-clamp ke `0` (`max(0, price - hpp)`).<br>4) Label UI di `admin/weights/index.blade.php` tertulis `"Weighted Sum Utility (SMCKP)"`.<br>5) Tidak ada tabel konfigurasi bobot & hasil perhitungan berversi. | Skor popularitas/utilitas bias, tidak ada pembedaan status kelengkapan data, dan ranking snack tercampur dengan nasi box. |
| 7 | **SMCKP & DP** | 1) `optimizeSnackBox()` memakai 0/1 Knapsack (maks 1 pcs per jenis snack) tanpa konfigurasi batas kuantitas/kategori admin.<br>2) Nasi Box belum menggunakan **Package Templates** dengan aturan *Replace & Recalculate*.<br>3) Belum ada tabel `optimization_runs` / `optimization_results` (snapshot hasil optimasi).<br>4) Belum ada pengujian pembanding DP vs Brute Force. | Belum sesuai kebutuhan Layanan 1 (Smart Snack Optimizer) dan Layanan 2 (Smart Nasi Box Optimizer berbasis template). |
| 8 | **Katalog Menu Pelanggan** | `menu.blade.php` hanya punya 3 tombol filter statis (`Semua`, `Makanan Utama`, `Snack & Jajanan`). Belum ada subkategori bertingkat, pencarian, filter harga, pengurutan, maupun pagination. | Katalog sulit ditelusuri jika jumlah menu bertambah dan field `category` masih bercampur fungsi dengan `component_type`. |
| 9 | **Snapshot Pesanan Custom** | `FrontController::processCheckout()` memverifikasi harga `custom_package` dari `component_ids`, tetapi detail komponen penyusunnya tidak disimpan ke snapshot `order_items` atau `optimization_results`. | Jika harga menu berubah di masa depan, rincian komponen pesanan lama sulit ditelusuri. |
| 10 | **Keamanan & Destructive Routes** | Terdapat route `DELETE /admin/historical-sales/truncate` dan aksi `HistoricalSale::truncate()` tanpa backup/konfirmasi bertahap. | Berisiko menghapus seluruh data penelitian 3 tahun secara permanen. |
