# IMPLEMENTATION PLAN — PENYEMPURNAAN ADELIA CATERING

**Tanggal:** 4 Desember 2026  
**Status:** Menunggu Persetujuan (FASE 3) sebelum eksekusi perubahan database dan aturan bisnis.

---

## Urutan Pelaksanaan Bertahap (Sesuai Master Prompt)

### FASE 4 — Perbaikan Database & Manajemen Data
1. **Migrasi Non-Destruktif Baru:**
   - Tambah `is_active`, `menu_category_id`, dan ubah `hpp` menjadi `nullable` pada `menus`.
   - Buat tabel `menu_categories` (hierarki kategori utama & subkategori).
   - Buat tabel `historical_import_batches`, `historical_transactions`, dan `historical_transaction_details`.
   - Buat tabel `menu_price_histories`, `menu_hpp_histories`, dan `menu_hpp_components`.
   - Buat tabel `package_templates`, `package_template_items`, `component_groups`, dan `component_options`.
   - Buat tabel `wsm_weight_configurations` dan `wsm_calculation_results`.
   - Buat tabel `optimization_runs`, `optimization_results`, `optimization_result_items`, serta `payments`.
   - Tambah kolom referensi snapshot pada `order_items`.
2. **Pemisahan Data DEMO / TEST / PRODUCTION:**
   - Amankan `DatabaseSeeder` agar tidak menjalankan seeder dummy secara otomatis di production.
   - Sediakan fixture khusus berlabel `TEST` untuk PHPUnit.
3. **Sistem Import CSV/Excel Bertahap & HPP Dapat Ditelusuri:**
   - Alur 8 tahap: Upload -> Preview -> Pemetaan Kolom -> Validasi -> Deteksi Duplikasi -> Konfirmasi -> Simpan Batch -> Laporan Hasil + Cakupan Tanggal/Bulan.
   - Hapus/amankan aksi `truncate` destruktif; mode *Replace* wajib membuat backup & konfirmasi eksplisit.
   - Pengelolaan HPP berbasis komponen biaya + riwayat HPP (tanpa estimasi % otomatis).

### FASE 5 — Implementasi Weighted Sum Model (WSM)
1. Pisahkan perhitungan WSM untuk layanan **Snack** dan **Nasi Box**.
2. Validasi ketat bobot (`a + b = 1`, `w1 + w2 = 1`, non-negatif, anti pembagian nol).
3. Tangani menu tanpa transaksi, HPP `NULL` (tandai belum valid), dan keuntungan negatif (normalisasi min-max / tervalidasi).
4. Simpan hasil perhitungan ke `wsm_calculation_results` beserta versi parameter dan periode data.
5. Perbaiki UI `/admin/weights` (ubah label menjadi `"Weighted Sum Model (WSM)"`, tampilkan status kelengkapan data & `"Belum dihitung"` jika kosong).

### FASE 6 — Implementasi SMCKP & Dynamic Programming
1. Refaktor `PackageOptimizerService` untuk membaca nilai utilitas valid dari hasil WSM dan hanya menyertakan menu aktif (`is_active = true`).
2. **Smart Snack Optimizer:** Gunakan konfigurasi admin (batas kuantitas/kategori), dukung pilihan kuantitas terbatas, dan dokumentasikan formulasi matematisnya.
3. **Smart Nasi Box Optimizer:** Dukung template paket (`package_templates`) dengan komponen wajib & opsional serta mekanisme **Replace & Recalculate** per box ($B_{\text{per\_box}} = B_{\text{total}} / \text{jumlah\_box}$).
4. Simpan snapshot hasil optimasi ke `optimization_runs`, `optimization_results`, dan `optimization_result_items`.

### FASE 7 — Perbaikan Frontend Pelanggan & Dashboard Admin
1. **Katalog Menu (`/menu`):** Tambah filter kategori bertingkat, subkategori dinamis, pencarian, filter harga, urutkan (termurah, termahal, popularitas valid), pagination, dan jumlah produk dinamis.
2. **Paket Katering (`/packages`):** Pisahkan antarmuka menjadi **Layanan 1: Smart Snack Optimizer** dan **Layanan 2: Smart Nasi Box Optimizer** dengan penjelasan rekomendasi dan integrasi keranjang/snapshot pesanan.
3. **Dashboard Admin:** Pastikan KPI membedakan data aktual vs belum tersedia, tambahkan menu manajemen kategori, riwayat harga, template paket, riwayat optimasi, dan pengujian WSM/SMCKP/DP terpisah.

### FASE 8 & 9 — Integrasi & Pengujian Wajib
1. Perbaiki/lengkapi environment `vendor/autoload.php` (`composer install` / `dump-autoload`) agar PHPUnit berjalan.
2. Buat Unit Test & Feature Test untuk WSM, SMCKP, DP (termasuk pembanding Brute Force pada dataset kecil), skenario Snack (Rp 20.000), skenario Nasi Box (Rp 5.000.000 / 100 box), serta pengujian UI/responsif di browser.

---

## Keputusan Bisnis & Metodologis yang Membutuhkan Konfirmasi (FASE 3)

Sebelum saya mengubah skema database dan aturan bisnis, mohon konfirmasi beberapa poin berikut:

1. **Bobot Awal WSM:** Apakah bobot default `a = 0.6, b = 0.4` (pembentuk popularitas) dan `w1 = 0.55, w2 = 0.45` (WSM popularitas vs keuntungan) sudah sesuai pedoman penelitian Anda, atau akan dikonfigurasi bebas oleh admin?
2. **Aturan Smart Snack Optimizer:** Apakah dalam satu paket snack boleh memilih jenis snack yang sama lebih dari 1 pcs? Dan apakah ada batas minimal/maksimal jumlah item atau kategori snack (atau diserahkan sepenuhnya ke konfigurasi admin)?
3. **Rumus Harga Smart Nasi Box Optimizer (Replace & Recalculate):** Saat pelanggan mengganti komponen pada template paket nasi box, apakah harga box dihitung sebagai:
   - *(Opsi A)* Penjumlahan langsung harga komponen terpilih + biaya kemasan/operasional template, atau
   - *(Opsi B)* `Harga Dasar Template + (Harga Komponen Pengganti - Harga Komponen Bawaan)`?
4. **Klasifikasi Subkategori Menu:** Daftar subkategori (`Roti`, `Donat`, `Pastry`, `Cake dan Bolu`, `Kue Basah`, `Gorengan`, `Jajanan Gurih`, `Lainnya`, serta subkategori makanan utama) apakah ingin langsung dibuatkan sebagai master `menu_categories` yang bisa diedit admin?
