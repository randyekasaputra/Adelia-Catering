# LAPORAN AUDIT PROYEK SKRIPSI ADELIA CATERING

**Tanggal Audit:** 5 Desember 2026  
**Metode Audit:** *Read-Only Static & Isolated In-Memory Verification* (tanpa mengubah source code, dataset, maupun database produksi)  
**Objek Audit:** Workspace `d:\laragon\www\adelia-catering`  
**Tujuan Laporan:** Sumber informasi teknis terverifikasi untuk penyusunan **BAB I, BAB II, dan BAB III** skripsi berjudul:  
> **"Pengembangan Sistem Rekomendasi Paket Menu Berbasis Web dengan SMCKP dan Dynamic Programming pada Adelia Catering"**

---

## 1. Ringkasan Eksekutif

Proyek `adelia-catering` merupakan aplikasi web e-commerce dan pemesanan katering berbasis **Laravel 10 (PHP 8.2)** dan **MySQL** yang mengintegrasikan **Sistem Rekomendasi Paket Menu** menggunakan **Weighted Sum Model (WSM)**, model optimasi **Selective Multiple-Choice Knapsack Problem (SMCKP)**, dan algoritma **Dynamic Programming (DP)**.

Hasil audit menunjukkan bahwa fondasi implementasi algoritma dan web **sudah berjalan dan teruji pada lingkungan terisolasi** (`14 passed, 68 assertions` pada `php artisan test`), namun terdapat **ketidaksesuaian penting dan celah data** yang wajib diperhatikan sebelum penyusunan skripsi dan sidang:

1. **Ketiadaan Data Aktual Objek Penelitian di Workspace (`CRITICAL`):** Tidak ditemukan file dataset transaksi riil 3 tahun (CSV/Excel) maupun data HPP aktual dari pemilik Adelia Catering di dalam workspace. Data menu yang tersedia (`166` item di `MenuSeeder.php` dan `adelia_catering_db.sql`) tidak memiliki nilai HPP (`hpp` tidak diisi / `0`), sedangkan `HistoricalSalesSeeder.php` hanya menghasilkan ~250 transaksi simulasi acak (`rand()`).
2. **Ketidaksesuaian Dokumen Konsep dengan Judul & Implementasi (`HIGH`):** File `KONSEP_SKRIPSI_ADELIA_CATERING.md` masih mencantumkan metodologi **CRISP-DM** dan model **MCKP** wajib 5 kategori, serta judul lama, padahal rancangan penelitian yang disetujui menggunakan **Waterfall**, **SMCKP** (kategori opsional boleh dilewati), **WSM**, dan **Dynamic Programming**.
3. **Celah Matematis pada Metode `optimize()` 5-Kategori (`HIGH`):**
   - Pada `PackageOptimizerService::optimize()` baris 612 & 628, pelewatan kategori opsional hanya diaktifkan jika `$budget < $minFullBudget`. Jika `$budget >= $minFullBudget`, kategori opsional dipaksa terisi (perilaku MCKP, bukan pure SMCKP).
   - Pada `PackageOptimizerService::formatMenuCandidate()` baris 940, nilai `$menu->effective_utility` yang sudah tersimpan di kolom `menus.utility_score` langsung dipakai dan menimpa bobot dinamis `$wPopularity` dan `$wProfit` yang dikirim ke `optimize()`.
4. **Keterkaitan 3 Varian Optimizer (`MEDIUM`):** Selain `optimize()` (SMCKP 5-kategori), kode terbaru menambahkan `optimizeSnack()` (**Bounded Quantity-Extended SMCKP**) dan `optimizeNasiBox()` (**Template Replace & Recalculate SMCKP**), yang perlu diselaraskan batasannya dengan rumusan masalah skripsi.
5. **Koneksi Database MySQL Lokal (`NOT VERIFIED`):** Server MySQL lokal tidak dapat diakses dari lingkungan sandbox audit (`SQLSTATE[HY000] [2002]`), sehingga status tabel aktual di MySQL aktif ditandai `NOT VERIFIED` dan diverifikasi melalui dump `adelia_catering_db.sql` serta migrasi kode.

---

## 2. Identitas dan Status Proyek

| Atribut | Nilai / Temuan Aktual | Bukti File / Sumber | Status |
|---|---|---|---|
| **Nama Proyek** | `laravel/laravel` (Aplikasi Web **Adelia Catering Jepara**) | `composer.json`, `resources/views/home.blade.php` | `VERIFIED` |
| **Root Directory** | `d:\laragon\www\adelia-catering` | Struktur workspace | `VERIFIED` |
| **Tujuan Utama Aplikasi** | Website katalog menu, pemesanan katering online (Midtrans Snap + kalender kuota), tracking pesanan, chatbot, serta sistem rekomendasi paket menu berbasis anggaran (WSM + SMCKP + DP) | `routes/web.php`, `FrontController.php`, `PackageController.php` | `VERIFIED` |
| **Status Pengembangan** | **Dalam pengembangan aktif (belum di-commit penuh)**: terdapat perubahan kerja (*uncommitted changes*) pada controller, service, view, dan migrasi baru bertanggal `2026_12_04` | `git status -sb` | `VERIFIED` |
| **Entry Point Aplikasi** | Web: `public/index.php` -> `routes/web.php`; CLI: `artisan` | `public/index.php`, `artisan` | `VERIFIED` |
| **Bahasa Pemrograman** | PHP (`^8.1`, terpasang PHP `8.2.12`), JavaScript (ES6), SQL, HTML/Blade | `composer.json`, `php -v` | `VERIFIED` |
| **Framework Backend** | Laravel Framework `^10.10` (`laravel/framework`) | `composer.json` | `VERIFIED` |
| **Framework Frontend** | Blade Templates + Tailwind CSS (CDN pada layout & admin) + Vite `^5.0.0` (`package.json`) | `resources/views/layouts/app.blade.php`, `resources/views/admin/layout.blade.php`, `package.json` | `VERIFIED` |
| **Database** | MySQL (`adelia_catering` pada konfigurasi lokal; SQLite `:memory:` pada `phpunit.xml`) | `.env` / `config/database.php`, `phpunit.xml`, `adelia_catering_db.sql` | `VERIFIED` |
| **Library Utama** | `midtrans/midtrans-php: ^2.6`, `guzzlehttp/guzzle: ^7.2`, `laravel/sanctum: ^3.3`, FontAwesome 6.4.0, ApexCharts (admin) | `composer.json`, `docs/AUDIT_PROJECT.md` | `VERIFIED` |
| **Arsitektur Aplikasi** | Monolith MVC Laravel + **Service Layer** (`PackageOptimizerService`, `PopularityCalculatorService`, `HistoricalImportService`) | `app/Http/Controllers/`, `app/Services/` | `VERIFIED` |
| **Autentikasi & Otorisasi** | Session-based Auth Laravel (`auth` middleware) khusus untuk rute `/admin/*` dengan `RateLimiter` (maks 5 gagal/60 detik per email+IP, 10 per IP); sisi pelanggan bersifat publik tanpa login | `routes/web.php#L27`, `AdminController.php#L36-L71` | `VERIFIED` |
| **Integrasi API** | Midtrans Snap Payment Gateway (`/checkout/process`, `/checkout/verify-payment`, `/payment/notification`) | `FrontController.php`, `config/midtrans.php`, `routes/api.php` | `VERIFIED` |
| **Lingkungan Pengembangan** | Windows + Laragon (`d:\laragon\www\adelia-catering`), PHP `8.2.12`, Node.js `v22.12.0` | `php -v`, `node -v` | `VERIFIED` |
| **Mekanisme Deployment** | Belum ditemukan skrip CI/CD, Dockerfile, atau konfigurasi server produksi | Pemeriksaan root directory | `NOT IMPLEMENTED` |
| **Cara Menjalankan Lokal** | Jalankan Apache/Nginx & MySQL Laragon, atur `.env`, atau jalankan `php artisan serve` + `npm run dev` (opsional karena CSS memakai Tailwind CDN) | `package.json`, `artisan` | `VERIFIED` |
| **Branch & Commit Git** | Branch aktif: `main` (`main...origin/main`). Commit terakhir: `e115eaa` (*feat: snack box 0/1 knapsack, admin restructuring, midtrans security & verification*), sebelumnya `bade15b`, `880b2ba`. Saat ini ada perubahan *unstaged/untracked* | `git status -sb`, `git log -n 5 --oneline` | `VERIFIED` |

---

## 3. Profil Objek dan Permasalahan Penelitian

Berdasarkan pemeriksaan seluruh dokumen (`KONSEP_SKRIPSI_ADELIA_CATERING.md`, `KONSEP_WEBSITE_DAN_DATABASE.md`, `docs/*`, view, dan seeder), informasi mengenai objek penelitian **Adelia Catering** dipisahkan secara tegas sebagai berikut:

### A. Fakta yang Didukung Dokumen Proyek
1. **Identitas Usaha dalam Sistem:** Nama usaha adalah **Adelia Catering Jepara** (`resources/views/home.blade.php`, `ChatbotController.php#L157`). Pada `ChatbotController.php#L459-L473` tercantum kontak/alamat placeholder atau profil seperti `Jl. Pemuda No. 123, Jepara, Jawa Tengah`, email `halo@adeliacatering.com`, jam operasional Senin–Jumat `08.00–17.00`, Sabtu `08.00–15.00`, Minggu libur (perlu dikonfirmasi apakah alamat & nomor kontak tersebut asli atau template).
2. **Jenis Produk dalam Katalog (`MenuSeeder.php` & `MenuCategorySeeder.php`):** Usaha menyediakan kategori **Makanan Utama** (Nasi Box / Menu Lunch, Berkat, Paket Tradisional/Acara Mapati/Mitoni, Tumpeng) dan **Snack & Jajanan** (Roti, Donat, Pastry, Cake dan Bolu, Kue Basah, Gorengan, Jajanan Gurih).
3. **Skema Pemesanan & Pembayaran di Aplikasi (`FrontController.php`):** Aplikasi mendukung pemesanan minimal H-3 (`min_advance_days = 3`), kuota harian (`max_orders_per_day = 100`), serta skema pembayaran DP 30%, DP 50%, dan Lunas 100% via Midtrans.

### B. Informasi Hasil Observasi atau Wawancara
- **Tidak ditemukan** transkrip wawancara, kuesioner, surat izin penelitian, maupun berita acara observasi lapangan di dalam workspace (`NOT FOUND`).

### C. Informasi yang Hanya Tertulis dalam Rancangan Penelitian (`KONSEP_SKRIPSI_ADELIA_CATERING.md`)
- Pelanggan datang membawa batasan anggaran (*budget*) tertentu tanpa mengetahui kombinasi menu optimal.
- Proses penyusunan paket menu diklaim masih manual dan memakan waktu.
- Pengelola membutuhkan keseimbangan antara popularitas menu dan keuntungan (Harga Jual dikurangi HPP).
- Disebutkan adanya data transaksi penjualan historis **3 tahun terakhir**, namun berkas fisiknya tidak ada di workspace.

### D. Asumsi yang Belum Memiliki Bukti
- Angka default bobot WSM ($\alpha = 0{,}60, \beta = 0{,}40, w_1 = 0{,}55, w_2 = 0{,}45$) berstatus `draft` dan belum memiliki dasar justifikasi wawancara pemilik usaha.
- Nilai HPP dan data transaksi 3 tahun belum terbukti bersumber dari pembukuan Adelia Catering.
- Kontak pada `ChatbotController.php` (`0812-3456-7890` vs `6287731932494` di `FrontController.php#L118`) mengandung ketidakkonsistenan dan harus dikonfirmasi.

### E. Informasi yang Harus Dikonfirmasi Langsung ke Pemilik Adelia Catering
Profil resmi usaha, alamat asli, jumlah pesanan rata-rata, proses penyusunan paket manual sebelum ada website, sumber HPP aktual per menu, kesediaan memberikan data penjualan historis riil, serta validasi bobot preferensi antara popularitas dan keuntungan.

---

## 4. Struktur Direktori dan Arsitektur Sistem

```text
adelia-catering/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── AdminController.php         # Panel admin, CRUD menu, HPP, import CSV, WSM, uji algoritma
│   │   │   ├── ChatbotController.php       # Chatbot keyword-matching & integrasi optimizer paket
│   │   │   ├── FrontController.php         # Katalog publik, checkout Midtrans, tracking pesanan
│   │   │   └── PackageController.php       # Halaman /packages & API optimize / optimize-snack / optimize-nasi-box
│   │   └── Middleware/
│   │       └── TrackWebsiteVisitor.php     # Pencatatan visitor_logs
│   ├── Models/                             # 29 file model Eloquent (Menu, Order, WSM, Optimization, dll.)
│   └── Services/
│       ├── HistoricalImportService.php     # Import CSV bertahap (stage, preview, validate, commit, rollback)
│       ├── PackageOptimizerService.php     # Inti SMCKP & Dynamic Programming (3 metode)
│       └── PopularityCalculatorService.php # Inti perhitungan Popularitas, Laba HPP, Normalisasi, & WSM
├── config/                                 # Konfigurasi Laravel & config/midtrans.php
├── database/
│   ├── migrations/                         # 22 file migrasi skema MySQL/SQLite
│   └── seeders/                            # 6 file seeder (DatabaseSeeder, MenuSeeder, HistoricalSalesSeeder, dll.)
├── docs/                                   # 8 dokumen teknis internal (audit, spesifikasi algoritma, testing)
├── resources/views/
│   ├── admin/                              # Tampilan panel admin (dashboard, weights, hpp, algorithm_test, dll.)
│   ├── layouts/app.blade.php               # Layout publik pelanggan
│   └── packages/                           # Halaman Smart Optimizer (/packages) & detail paket
├── routes/
│   ├── web.php                             # Seluruh route web & endpoint JSON optimizer/chatbot
│   └── api.php                             # Route Sanctum & webhook Midtrans
├── tests/
│   ├── Feature/WebsiteEndpointsTest.php    # Uji endpoint publik, autentikasi admin, Midtrans, chatbot
│   └── Unit/
│       ├── SmckpAndDpTest.php              # Uji DP vs Brute Force, Snack Optimizer, Nasi Box Optimizer
│       └── WsmServiceTest.php              # Uji validasi bobot, missing HPP, no transactions, laba negatif
├── adelia_catering_db.sql                  # Dump SQL database lama (10 tabel)
├── adelia_catering_db_clean.sql            # Dump SQL versi bersih tanpa data order dummy
├── KONSEP_SKRIPSI_ADELIA_CATERING.md       # Dokumen konsep skripsi terdahulu
└── KONSEP_WEBSITE_DAN_DATABASE.md          # Dokumentasi konsep website & skema lama
```

---

## 5. Teknologi yang Digunakan

| Kategori | Teknologi / Paket | Versi / Spesifikasi | Bukti |
|---|---|---|---|
| Bahasa | PHP | `^8.1` (Terpasang `8.2.12`) | `composer.json`, `php -v` |
| Backend Framework | Laravel Framework | `^10.10` (`10.50.2` di `docs/TESTING_REPORT.md`) | `composer.json` |
| Frontend Build & CSS | Tailwind CSS (CDN), Vite, Laravel Vite Plugin, Axios | Vite `^5.0.0`, Axios `^1.6.4` | `package.json`, `resources/views/layouts/app.blade.php` |
| Database | MySQL (`8.0.30` pada dump SQL); SQLite `:memory:` untuk testing | `adelia_catering_db.sql`, `phpunit.xml` | `config/database.php` |
| Payment Gateway | `midtrans/midtrans-php` | `^2.6` | `composer.json`, `FrontController.php` |
| Testing | `phpunit/phpunit` + `mockery/mockery` | PHPUnit `^10.1` (`10.5.63`) | `composer.json`, `php artisan test` |

---

## 6. Fitur Website dan Aktor Pengguna

### A. Sisi Pelanggan (`FrontController`, `PackageController`, `ChatbotController`)
### B. Sisi Administrator (`AdminController`)

| No. | Aktor | Fitur | Cara Kerja Aktual | File Implementasi | Status | Catatan |
|---|---|---|---|---|---|---|
| 1 | Pelanggan | Landing Page (`/`) | Menampilkan hero section dengan tombol navigasi ke `/packages` dan `/menu` | `FrontController::home`, `resources/views/home.blade.php` | `VERIFIED` | Gambar hero memakai URL Unsplash eksternal |
| 2 | Pelanggan | Katalog Menu (`/menu`) | Query `menus` aktif dengan pencarian nama, filter kategori (`all`, `makanan_utama`, `snack`), subkategori `menu_category_id`, rentang harga, sorting (`price_asc`, `price_desc`, `popularity`), pagination 12 item | `FrontController::menu`, `resources/views/menu.blade.php` | `VERIFIED` | Teruji pada `WebsiteEndpointsTest` |
| 3 | Pelanggan | Detail Menu (`/menu/{id}`) | Menampilkan detail 1 menu dari DB beserta 3 rekomendasi menu sejenis | `FrontController::menuDetail`, `resources/views/menu-detail.blade.php` | `VERIFIED` | Tidak lagi hardcoded |
| 4 | Pelanggan | Rekomendasi Paket Otomatis (`/packages`) | Menyediakan 2 tab layanan: **Nasi Box** (`/api/packages/optimize-nasi-box`) dan **Snack Box** (`/api/packages/optimize-snack`), serta endpoint kompatibilitas `/api/packages/optimize`. Mendukung mode *Per Box* maupun *Total Anggaran + Jumlah Porsi*, menampilkan harga paket, sisa anggaran, skor utilitas, dan tombol masuk keranjang | `PackageController::index`, `optimize`, `optimizeSnack`, `optimizeNasiBox`, `resources/views/packages/index.blade.php` | `VERIFIED` | Jika belum ada `package_templates` di DB, `optimizeNasiBox()` otomatis fallback ke `optimize()` 5-kategori |
| 5 | Pelanggan | Kustomisasi Paket | Pelanggan dapat mencentang/melepas kategori pada mode 5-kategori dan memilih preferensi lauk (`all`, `ayam`, `daging`, `ikan`) | `PackageController::optimize`, `PackageOptimizerService::getCandidates` | `VERIFIED` | Preferensi lauk dicocokkan lewat substring nama menu |
| 6 | Pelanggan | Keranjang & Checkout (`/checkout`) | Keranjang disimpan di `localStorage` browser; saat checkout, `processCheckout` memvalidasi kalender (min H-3, tanggal diblokir, kuota harian), memverifikasi ulang harga di server (*anti price tampering*), membuat `Order` & `OrderItem`, lalu meminta Snap Token Midtrans | `FrontController::checkout`, `processCheckout`, `verifyPayment` | `VERIFIED` | Webhook `/payment/notification` memvalidasi `signature_key` |
| 7 | Pelanggan | Pelacakan Pesanan (`/tracking`) | Mencari status order (`pending`, `paid`, `cooking`, `shipping`, `completed`, `cancelled`) dengan verifikasi 4 digit terakhir nomor WA | `FrontController::tracking`, `resources/views/tracking.blade.php` | `VERIFIED` | Dilindungi throttle `20,1` |
| 8 | Pelanggan | Chatbot Interaktif (`/api/chatbot`) | Deteksi intent berbasis keyword (*greeting*, *tracking*, *package*, *budget*, *menu_search*, dll.). Jika terdapat angka budget `>= 18000`, memanggil `PackageOptimizerService::optimize()` | `ChatbotController::chat`, `handlePackageRecommendation` | `VERIFIED` | Hanya memanggil mode 5-kategori `optimize()` |
| 9 | Admin | Login & Autentikasi (`/admin/login`) | Form login email & password, proteksi `RateLimiter` (5x/60s per email+IP, 10x per IP) | `AdminController::showLogin`, `login`, `logout` | `VERIFIED` | Akun default seeder: `admin@admin.com` |
| 10 | Admin | Dashboard (`/admin/dashboard`) | Menampilkan KPI order, pendapatan (dari `dp_amount` status valid), grafik mingguan/bulanan/tahunan, prediksi SMA N=3, top 5 menu dari `order_items`, hari tersibuk, dan ringkasan `visitor_logs` | `AdminController::dashboard`, `resources/views/admin/dashboard.blade.php` | `VERIFIED` | Menggunakan query agregasi DB |
| 11 | Admin | Pengelolaan Menu & Kategori | CRUD menu (termasuk `hpp`, `component_type`, `calories`, `menu_category_id`) serta manajemen kategori parent-child (`/admin/categories`) | `AdminController::menus`, `storeMenu`, `updateMenu`, `destroyMenu`, `categoriesIndex` | `VERIFIED` | Menggantikan asumsi HPP otomatis dengan `null` jika kosong |
| 12 | Admin | Pengelolaan HPP (`/admin/hpp`) | Menampilkan daftar menu, margin, profit, dan form update massal HPP (`bulkUpdateHpp`) | `AdminController::hppManagement`, `bulkUpdateHpp` | `VERIFIED` | Perubahan HPP meminta admin klik hitung ulang WSM secara manual |
| 13 | Admin | Pengelolaan Data Transaksi (`/admin/historical-sales`) | Menampilkan data `historical_sales`, download template CSV, import langsung (`importHistoricalSales`), serta import bertahap (`stage`, `validate`, `commit`, `rollback`) | `AdminController::historicalSales`, `HistoricalImportService` | `VERIFIED` | Terdapat 2 alur: import langsung (legacy) & import bertahap |
| 14 | Admin | Bobot & Popularitas WSM (`/admin/weights`) | Mengatur bobot $\alpha, \beta, w_1, w_2$ dan memicu `PopularityCalculatorService::calculateAll()` | `AdminController::weightsIndex`, `recalculateWeights` | `VERIFIED` | Parameter bobot awal berstatus `draft` |
| 15 | Admin | Pengaturan Snack Optimizer (`/admin/snack-config`) | Mengatur `min_total_pcs`, `max_total_pcs`, `max_qty_per_item`, `min_unique_items` | `AdminController::snackConfigIndex`, `saveSnackConfig` | `VERIFIED` | Disimpan di `snack_optimizer_configs` |
| 16 | Admin | Quick Recommender & Pengujian Algoritma | `/admin/recommender` menghasilkan rekomendasi paket + template pesan WhatsApp; `/admin/algorithm-test` menjalankan batch optimasi multi-budget | `AdminController::budgetRecommender`, `calculateBudgetRecommendation`, `algorithmTest`, `runAlgorithmTest` | `VERIFIED` | `/admin/algorithm-test` belum menjalankan pembanding Brute Force di UI |
| 17 | Admin | Pesanan, Kalender, Laporan & Pengunjung | Manajemen status order + kurir + cetak nota, kalender kuota/blokir tanggal, laporan penjualan + export CSV, analitik `visitor_logs` | `AdminController::orders`, `bookingCalendar`, `salesReport`, `visitors` | `VERIFIED` | Berfungsi penuh di controller |

---

## 7. Dataset dan Statistik Deskriptif

### A. Inventaris Sumber Data di Workspace

Tidak ditemukan file CSV, Excel (`.xlsx`/`.xls`), maupun JSON dataset eksternal di seluruh workspace (termasuk `storage/app/imports/historical/` yang belum ada). Seluruh data yang ditemukan berasal dari seeder dan dump SQL:

| No. | Nama File / Tabel | Lokasi | Format | Klasifikasi Sumber Data | Jumlah Baris | Status Penggunaan di Website |
|---|---|---|---|---|---|---|
| 1 | `MenuSeeder.php` | `database/seeders/MenuSeeder.php` | PHP Seeder | **Data simulasi/katalog awal** (166 menu tanpa HPP dan tanpa bukti sumber pembukuan resmi) | `166` baris | Sumber pengisian awal tabel `menus` |
| 2 | `MenuComponentSeeder.php` | `database/seeders/MenuComponentSeeder.php` | PHP Seeder | **Data simulasi/pelengkap** (11 komponen hidangan tambahan) | `11` baris | Pelengkap 5 kategori SMCKP di `menus` |
| 3 | `HistoricalSalesSeeder.php` | `database/seeders/HistoricalSalesSeeder.php` | PHP Seeder | **Data simulasi acak (`rand()`)** untuk 250 transaksi (2023–2025) | ~250 transaksi (dinamis `rand(2,5)` item/tx) | Tidak dipanggil otomatis di `DatabaseSeeder.php` saat ini |
| 4 | `CateringPackageSeeder.php` | `database/seeders/CateringPackageSeeder.php` | PHP Seeder | **Data simulasi/seed paket** (3 paket unggulan) | `3` paket | Sumber `catering_packages` |
| 5 | `adelia_catering_db.sql` | Root proyek | SQL Dump | **Data dump lokal** (berisi `166` menu dari `MenuSeeder`, `4` order uji, `2` `booking_settings`, `1` user admin) | `166` menu, `4` order, `4` order_items | Snapshot database sebelum migrasi `2026_12_04` |
| 6 | `adelia_catering_db_clean.sql` | Root proyek | SQL Dump | **Data dump lokal bersih** (tanpa tabel `orders`/`order_items` isi) | `166` menu, `0` order | Snapshot bersih untuk setup awal |

### B. Statistik Deskriptif Dataset Menu (`MenuSeeder.php` & `adelia_catering_db.sql`)

Hasil parsing aktual terhadap `MenuSeeder.php` dan `adelia_catering_db.sql`:
- **Jumlah Menu:** `166` item (tidak ada duplikat nama).
- **Jumlah Kategori (`category`):** `2` kategori (`snack`: `157` item; `makanan`: `9` item).
- **Harga Jual:**
  - Minimum: **Rp 3.200** (`Roti Fla Samping`)
  - Maksimum: **Rp 450.000** (`Dekem Ayam`, `Paket Tumpeng Nasi Kuning`)
  - Rata-rata: **Rp 10.487,35**
  - Median: **Rp 3.800,00**
- **Data HPP (`hpp`):** Pada `MenuSeeder.php` dan `adelia_catering_db.sql`, seluruh `166` menu **belum memiliki data HPP** (kolom `hpp` belum ada pada dump SQL lama, dan tidak diisi pada `MenuSeeder.php`). Oleh karena itu, statistik HPP aktual, keuntungan minimum/maksimum/rata-rata, serta jumlah menu laba negatif/nol/positif pada data riil Adelia Catering berstatus **NOT VERIFIED / Tidak Tersedia**.
- **Anomali Data Menu:** Pada kategori `snack`, `156` item berada di rentang Rp 3.200 – Rp 4.900, namun terdapat `1` item outlier yaitu `Roti Cup Coklat` seharga **Rp 13.000**. Pada kategori `makanan`, terdapat `2` item berharga Rp 450.000 (`Dekem Ayam` dan `Paket Tumpeng Nasi Kuning`) yang merupakan paket skala besar/tumpeng, bukan per porsi box.

**Contoh 6 Baris Dataset Menu (`MenuSeeder.php`):**

| ID/Urutan | Nama Menu | Kategori | Harga Jual (Rp) | HPP | Keterangan |
|---|---|---|---|---|---|
| 1 | Roti Buttercream | `snack` | 3.500 | Tidak tersedia | Snack satuan |
| 2 | Roti Boy Cup | `snack` | 4.900 | Tidak tersedia | Snack satuan |
| 18 | Roti Cup Coklat | `snack` | 13.000 | Tidak tersedia | Outlier harga snack |
| 158 | Nasi Box Bandeng Presto | `makanan` | 25.000 | Tidak tersedia | Paket nasi box |
| 161 | Nasi Box Ayam Katsu | `makanan` | 25.000 | Tidak tersedia | Paket nasi box |
| 166 | Paket Tumpeng Nasi Kuning | `makanan` | 450.000 | Tidak tersedia | Paket tumpeng |

### C. Dataset Transaksi (`historical_sales` / `historical_transactions` / `orders`)
- **Transaksi Historis (`historical_sales` / `historical_transactions`):** Tidak ada file CSV/dataset transaksi riil 3 tahun di workspace (`0` baris terverifikasi dari data riil). Seeder `HistoricalSalesSeeder.php` menghasilkan data sintetis acak (`250` invoice antara `2023-01-01` s/d `2025-12-31`, `2–5` item per invoice, qty `10–40` atau `50–200`).
- **Transaksi Website (`adelia_catering_db.sql`):** Terdapat `4` transaksi `orders` (dengan `4` baris `order_items`), seluruhnya merupakan data uji lokal bertanggal Juni 2026.

---

## 8. Struktur Database

Berdasarkan seluruh file di `database/migrations/` (hingga migrasi `2026_12_04_000006`), skema database mendefinisikan **22 tabel** (ditambah tabel sistem Laravel `users`, `password_reset_tokens`, `failed_jobs`, `personal_access_tokens`). Karena server MySQL tidak dapat diakses dari sandbox, sinkronisasi migrasi `2026_12_04` pada database MySQL lokal berstatus `NOT VERIFIED` (namun terverifikasi berjalan sukses pada SQLite `:memory:` saat `php artisan test`).

### Ringkasan Tabel Inti Penelitian

| Tabel | Primary Key | Foreign Key Utama | Fungsi dalam Sistem |
|---|---|---|---|
| `menu_categories` | `id` | `parent_id -> menu_categories.id` | Kategori katalog bertingkat (*parent-child*) |
| `menus` | `id` | `menu_category_id -> menu_categories.id` | Katalog menu, `price`, `hpp` (nullable), `component_type`, `is_active`, cache `popularity_score` & `utility_score` |
| `menu_price_histories` | `id` | `menu_id -> menus.id`, `created_by -> users.id` | Riwayat perubahan harga jual per periode |
| `menu_hpp_histories` | `id` | `menu_id -> menus.id`, `created_by -> users.id` | Riwayat HPP aktual (bahan baku, kemasan, tenaga kerja, overhead) per periode |
| `menu_hpp_components` | `id` | `menu_hpp_history_id -> menu_hpp_histories.id` | Rincian bahan penyusun HPP |
| `historical_import_batches` | `id` | `imported_by -> users.id` | Pelacakan batch import CSV (status, mapping, backup) |
| `historical_transactions` | `id` | `import_batch_id -> historical_import_batches.id` | Header transaksi historis (`invoice_no`, `transaction_date`, unique pair) |
| `historical_transaction_details` | `id` | `historical_transaction_id`, `menu_id`, `import_batch_id` | Detail item transaksi historis (`qty`, `unit_price`, `subtotal`, `validation_status`) |
| `historical_sales` | `id` | `menu_id -> menus.id` | Tabel historis versi lama (masih disinkronkan saat import) |
| `wsm_weight_configurations` | `id` | `created_by -> users.id` | Konfigurasi berversi bobot $\alpha, \beta, w_1, w_2$ per `service_type` |
| `wsm_calculation_results` | `id` | `wsm_weight_configuration_id`, `menu_id` | Hasil kalkulasi WSM per menu, menyimpan `norm_popularity`, `norm_profit`, `utility_score`, `data_status` |
| `menu_weights` | `id` | `menu_id -> menus.id` | Cache bobot WSM versi lama (masih disinkronkan oleh `PopularityCalculatorService`) |
| `package_templates` & `package_template_items` | `id` | `package_template_id`, `component_group_id`, `default_menu_id` | Template paket Nasi Box & aturan komponen wajib/opsional |
| `component_groups` & `component_options` | `id` | `component_group_id`, `menu_id` | Opsi pengganti komponen beserta `price_adjustment` |
| `snack_optimizer_configs` | `id` | `updated_by -> users.id` | Aturan batas pcs & variasi item untuk Smart Snack Optimizer |
| `optimization_runs`, `optimization_results`, `optimization_result_items` | `id` | `package_template_id`, `wsm_weight_configuration_id`, `optimization_run_id`, `menu_id` | Snapshot setiap eksekusi optimasi DP, trace backtracking, dan item terpilih |
| `orders`, `order_items`, `payments` | `id` | `order_id`, `menu_id`, `optimization_result_id` | Transaksi pemesanan online & pembayaran Midtrans |

### Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    MENU_CATEGORIES ||--o{ MENU_CATEGORIES : "parent_id"
    MENU_CATEGORIES ||--o{ MENUS : "menu_category_id"
    MENUS ||--o{ MENU_PRICE_HISTORIES : "menu_id"
    MENUS ||--o{ MENU_HPP_HISTORIES : "menu_id"
    MENU_HPP_HISTORIES ||--o{ MENU_HPP_COMPONENTS : "menu_hpp_history_id"
    HISTORICAL_IMPORT_BATCHES ||--o{ HISTORICAL_TRANSACTIONS : "import_batch_id"
    HISTORICAL_TRANSACTIONS ||--o{ HISTORICAL_TRANSACTION_DETAILS : "historical_transaction_id"
    MENUS ||--o{ HISTORICAL_TRANSACTION_DETAILS : "menu_id"
    WSM_WEIGHT_CONFIGURATIONS ||--o{ WSM_CALCULATION_RESULTS : "wsm_weight_configuration_id"
    MENUS ||--o{ WSM_CALCULATION_RESULTS : "menu_id"
    PACKAGE_TEMPLATES ||--o{ PACKAGE_TEMPLATE_ITEMS : "package_template_id"
    COMPONENT_GROUPS ||--o{ PACKAGE_TEMPLATE_ITEMS : "component_group_id"
    COMPONENT_GROUPS ||--o{ COMPONENT_OPTIONS : "component_group_id"
    MENUS ||--o{ COMPONENT_OPTIONS : "menu_id"
    OPTIMIZATION_RUNS ||--|| OPTIMIZATION_RESULTS : "optimization_run_id"
    OPTIMIZATION_RESULTS ||--o{ OPTIMIZATION_RESULT_ITEMS : "optimization_result_id"
    ORDERS ||--o{ ORDER_ITEMS : "order_id"
    ORDERS ||--o{ PAYMENTS : "order_id"
    OPTIMIZATION_RESULTS ||--o{ ORDER_ITEMS : "optimization_result_id"
```

---

## 9. Preprocessing Data

Tahapan preprocessing aktual yang terverifikasi di source code:

| Tahap | Input | Proses Aktual | Output | File & Fungsi |
|---|---|---|---|---|
| **1. Parsing & Pemetaan Kolom CSV** | File CSV mentah | Menghapus UTF-8 BOM, mendeteksi delimiter `;` atau `,`, melakukan auto-guess pemetaan kolom header | Array header & mapping kolom | `HistoricalImportService::readCsvRaw()`, `guessColumnMapping()` |
| **2. Data Cleaning & Validasi Baris** | Baris CSV + mapping | Trim spasi, validasi `invoice_no`, `menu_name`, parsing tanggal via `Carbon::parse()->format('Y-m-d')`, sanitasi angka `qty` (`> 0`), `unit_price`, `discount`, `subtotal` | Baris tervalidasi atau daftar error | `HistoricalImportService::parseRowWithMapping()` |
| **3. Deteksi & Penanganan Duplikat** | `invoice_no \| transaction_date \| menu_name` | Mengecek kunci komposit terhadap data existing (mode `append`) dan duplikat intra-file; baris duplikat dilewati (*skip*) | Status `duplicate` / dilewati saat commit | `HistoricalImportService::validateBatch()`, `commitBatch()` |
| **4. Pencocokan Menu (*Menu Matching*)** | `menu_name` CSV | Pencocokan eksak `strtolower(trim($name))` dengan tabel `menus` (pada import bertahap); jika tidak cocok, `menu_id = null` | `menu_id` terhubung atau `null` | `HistoricalImportService::parseRowWithMapping()` |
| **5. Penyaringan Transaksi Valid** | Tabel `historical_transactions` & `details` | Memfilter `validation_status = 'valid'`, `status != 'cancelled'`, dan `is_test = false` | Statistik penjualan bersih per menu | `PopularityCalculatorService::fetchSalesStats()` |
| **6. Penyaringan Menu Aktif & Pemisahan Layanan** | Tabel `menus` | Memfilter `is_active = true`, memisahkan `component_type = 'snack'` vs `!= 'snack'` | Koleksi kandidat terpisah per layanan | `PopularityCalculatorService::calculateForService()` |
| **7. Penanganan Menu Tanpa Transaksi / Tanpa HPP** | Menu aktif | Menu tanpa transaksi ditandai `no_transactions` (`utility_score = null`); menu tanpa HPP ditandai `missing_hpp` (`utility_score = null`) | `data_status` pada `wsm_calculation_results` | `PopularityCalculatorService::calculateForService()#L168-L184` |
| **8. Normalisasi Kriteria** | $Q_i, F_i$, dan $\Pi_i$ | Popularitas: rasio terhadap nilai maksimum ($Q_i/Q_{\max}$ dan $F_i/F_{\max}$); Keuntungan: **Min-Max Normalization** | `norm_popularity` dan `norm_profit` dalam $[0, 1]$ | `PopularityCalculatorService::calculateForService()#L150-L165` |

---

## 10. Perhitungan Popularitas

Implementasi terdapat di `app/Services/PopularityCalculatorService.php` (`calculateForService()`, baris 103–155, dan `fetchSalesStats()`, baris 296–355):

- **Definisi Popularitas:** Kombinasi linear berbobot dari **volume porsi terjual** ($Q_i$) dan **frekuensi transaksi unik** ($F_i$).
- **Sumber Data:** Utama dari `historical_transaction_details` join `historical_transactions`; fallback ke `historical_sales` jika tabel detail kosong.
- **Periode Data:** Mendukung parameter opsional `$periodStart` dan `$periodEnd`; default seluruh periode yang tersedia.
- **Penanganan Pembatalan & Uji:** Mengecualikan `status = 'cancelled'` dan `is_test = true` (kecuali `$includeTestTransactions = true`).
- **Penanganan Menu Belum Pernah Terjual:** Jika `$totalQty == 0` atau `$totalTrans == 0`, `norm_popularity = null`, `popularity_score = null`, dan `data_status = 'no_transactions'` (tidak diberi nilai fallback).
- **Cakupan Normalisasi:** Dihitung **per layanan** (`snack` dipisah dari `nasi_box`), bukan global seluruh menu dan bukan per sub-kategori hidangan.
- **Pembaruan:** Tidak otomatis setiap transaksi baru; dipicu manual oleh admin melalui tombol **"Hitung Ulang WSM"** (`/admin/weights/recalculate`) atau setelah import CSV.
- **Rumus Aktual:**
  $$P_i = 100 \times \left(\alpha \cdot \frac{Q_i}{Q_{\max}} + \beta \cdot \frac{F_i}{F_{\max}}\right)$$
  dengan default $\alpha = 0{,}60$ dan $\beta = 0{,}40$ ($\alpha + \beta = 1$). Rentang nilai `norm_popularity` adalah $[0, 1]$ dan `popularity_score` adalah $[0, 100]$.

---

## 11. Perhitungan HPP dan Keuntungan

Implementasi terdapat di `app/Models/Menu.php` (baris 28–58) dan `app/Services/PopularityCalculatorService.php` (baris 115–165, 357–378):

- **Sumber HPP:** Berasal dari input pemilik/admin (`menus.hpp` atau tabel `menu_hpp_histories` dengan `is_actual = true`). Sistem **tidak lagi** mengestimasi HPP menggunakan persentase (68% harga jual sudah dihapus). Jika HPP kosong atau 0, `resolveHppForMenu()` mengembalikan `null`.
- **Komponen HPP:** Skema database `menu_hpp_histories` menyediakan kolom `ingredient_cost`, `packaging_cost`, `direct_labor_cost`, `overhead_cost`, serta tabel `menu_hpp_components`, namun pada UI `admin/hpp/index.blade.php` dan `AdminController::bulkUpdateHpp()` saat ini admin baru menginput angka total HPP per porsi secara langsung.
- **Satuan & Rumus Keuntungan:** Dihitung per unit/porsi menu dengan rumus selisih langsung:
  $$\Pi_i = \text{Harga Jual}_i - \text{HPP}_i$$
  Nilai ini merupakan **estimasi laba kotor / selisih harga jual dan HPP per porsi**.
- **Normalisasi Keuntungan & Penanganan Laba Negatif:** Menggunakan **Min-Max Normalization**:
  $$R_{\text{laba}, i} = \begin{cases} \dfrac{\Pi_i - \Pi_{\min}}{\Pi_{\max} - \Pi_{\min}}, & \text{jika } \Pi_{\max} \neq \Pi_{\min} \\ 1{,}0 \text{ (jika } \Pi_i > 0\text{) atau } 0{,}0, & \text{jika } \Pi_{\max} = \Pi_{\min} \end{cases}$$
  Metode ini aman terhadap keuntungan negatif ($\Pi_i < 0$) karena $\Pi_{\min}$ dipetakan ke `0.0` tanpa pembagian dengan nol.
- **Dampak Perubahan Harga/HPP:** Perubahan di menu HPP baru memengaruhi rekomendasi setelah admin menjalankan **Hitung Ulang WSM** (`/admin/weights/recalculate`).

---

## 12. Implementasi Weighted Sum Model

Implementasi berada pada `PopularityCalculatorService::calculateForService()` (`app/Services/PopularityCalculatorService.php#L168-L171`):

- **Rumus Aktual:**
  $$U_i = \left(w_1 \cdot \text{norm\_popularity}_i + w_2 \cdot \text{norm\_profit}_i\right) \times 100$$
  dengan skala hasil $U_i \in [0, 100]$.
- **Bobot Default:** $w_1 = 0{,}55$ (popularitas) dan $w_2 = 0{,}45$ (keuntungan). Bobot dapat diubah melalui halaman Admin (`/admin/weights`) dan divalidasi oleh `validateWeights()` agar non-negatif dan $w_1 + w_2 = 1{,}0$.
- **Kesesuaian dengan Rancangan Penelitian:** Rumus dan normalisasi kedua kriteria ke skala $[0, 1]$ sudah **sesuai** dengan rancangan $U_i = w_p \cdot P_i + w_k \cdot K_i$ (dengan faktor skala 100).
- **Ketidaksesuaian yang Ditemukan:** Pada `PackageOptimizerService::formatMenuCandidate()` baris 940, ketika endpoint `/api/packages/optimize` menerima parameter bobot dinamis `w_popularity` dan `w_profit`, kode menulis:
  ```php
  $utilityScore = $menu->effective_utility ?? round(($wPopularity * $popularityScore) + ($wProfit * $profitScore), 2);
  ```
  Karena `$menu->effective_utility` sudah terisi dari kalkulasi WSM tersimpan, perubahan bobot via parameter API `/api/packages/optimize` atau `/admin/algorithm-test/run` **tidak mengubah skor utilitas** selama `menus.utility_score > 0`.

### Tabel Verifikasi Perhitungan WSM (8 Menu Skenario Pengujian In-Memory)

Data berikut dijalankan langsung menggunakan `PopularityCalculatorService::calculateForService('nasi_box')` dengan $\alpha=0{,}60, \beta=0{,}40, w_1=0{,}55, w_2=0{,}45$ ($Q_{\max}=400, F_{\max}=12, \Pi_{\min}=1700, \Pi_{\max}=6500$):

| Menu | $Q_i$ | $F_i$ | Popularitas Awal ($P_i$) | Keuntungan Awal ($\Pi_i$, Rp) | Norm. Pop ($R_{\text{pop}}$) | Norm. Profit ($R_{\text{laba}}$) | Bobot $(w_1, w_2)$ | Utilitas Akhir ($U_i$) |
|---|---|---|---|---|---|---|---|---|
| Nasi Putih Pulen Wangi | 400 | 12 | 100,00 | 1.800 | 1,0000 | 0,0208 | (0,55; 0,45) | **55,94** |
| Nasi Kuning | 250 | 8 | 64,17 | 2.500 | 0,6417 | 0,1667 | (0,55; 0,45) | **42,80** |
| Ayam Bakar Bumbu Rujak | 300 | 10 | 78,33 | 5.500 | 0,7833 | 0,7917 | (0,55; 0,45) | **78,71** |
| Rendang Daging Sapi Suwir | 180 | 6 | 47,00 | 6.500 | 0,4700 | 1,0000 | (0,55; 0,45) | **70,85** |
| Tempe Orek Manis Kering | 320 | 9 | 78,00 | 1.700 | 0,7800 | 0,0000 | (0,55; 0,45) | **42,90** |
| Sambal Goreng Ati Kentang | 200 | 7 | 53,33 | 2.200 | 0,5333 | 0,1042 | (0,55; 0,45) | **34,02** |
| Tumis Buncis Jagung Manis | 280 | 9 | 72,00 | 1.700 | 0,7200 | 0,0000 | (0,55; 0,45) | **39,60** |
| Capcay Sayur Segar Saus Tiram | 220 | 7 | 56,33 | 1.900 | 0,5633 | 0,0417 | (0,55; 0,45) | **32,86** |

Verifikasi manual: Untuk *Ayam Bakar Bumbu Rujak*, $(0{,}55 \times 0{,}7833 + 0{,}45 \times 0{,}7917) \times 100 = (0{,}430815 + 0{,}356265) \times 100 = 78{,}708 \approx \mathbf{78{,}71}$ (konsisten 100% dengan output sistem).

---

## 13. Formulasi SMCKP

Pada `app/Services/PackageOptimizerService.php`, terdapat **tiga implementasi optimasi** yang berbeda:

1. **`optimize()` (SMCKP 5-Kategori Standar, baris 546–743):**
   - **Kelompok ($k=1..5$):** `karbohidrat` (wajib), `lauk_utama` (wajib), `lauk_pendamping` (opsional), `sayur` (opsional), `snack` (opsional).
   - **Biaya item:** Harga jual `menus.price` (bukan HPP produksi; sistem membedakan anggaran pembelian pelanggan dari HPP).
   - **Perbedaan Matematis Penting:** Pada baris 612 (`$allowAutoSelectiveSkip = ($budget < $minFullBudget);`), kategori opsional **hanya boleh dilewati jika `budget < minFullBudget`** (atau tidak dicentang). Jadi secara matematis aktual:
     $$\sum_{j \in C_k} x_{kj} = 1 \quad \forall k \in \{\text{karbohidrat}, \text{lauk\_utama}\}$$
     $$\sum_{j \in C_k} x_{kj} \begin{cases} \le 1, & \text{jika } B < B_{\min,\text{full}} \text{ atau } k \text{ nonaktif} \\ = 1, & \text{jika } B \ge B_{\min,\text{full}} \text{ dan } k \text{ aktif} \end{cases}$$
   - **Kendala Anggaran:** $\sum_{k=1}^{5} \sum_{j \in C_k} p_{kj} x_{kj} \le B$.

2. **`optimizeNasiBox()` (SMCKP Template Replace & Recalculate, baris 286–541):**
   - Menggunakan `PackageTemplate` (`base_price` + selisih `price_adjustment` komponen pengganti terhadap komponen default).
   - Setiap tahap grup komponen memiliki `is_required`. Jika `!is_required`, opsi skip **selalu** tersedia pada semua tingkat anggaran ($\sum_{j \in C_k} x_{kj} \le 1$), sehingga ini merupakan implementasi **SMCKP murni**.

3. **`optimizeSnack()` (Bounded Quantity-Extended SMCKP, baris 44–279):**
   - Memilih kuantitas $q_i \in \{0, 1, \dots, q_{\max,i}\}$ per jenis snack dengan kendala total biaya $\le B_{\text{paket}}$, batas $P_{\min} \le \sum q_i \le P_{\max}$, dan variasi unik $\sum \mathbb{I}(q_i > 0) \ge V_{\min}$ dari `snack_optimizer_configs`.

---

## 14. Implementasi Dynamic Programming

Analisis terperinci terhadap metode utama penelitian **`PackageOptimizerService::optimize()`** (`app/Services/PackageOptimizerService.php#L546-L743`):

- **Struktur Data & Definisi State:** Tabel asosiatif sparse `$dp[k][cost]`, di mana $k \in \{0..5\}$ adalah indeks tahap kategori dan `cost` adalah total biaya eksak dalam satuan Rupiah bulat (`int`, **tidak ada scaling/pembulatan harga** sehingga nol risiko overbudget akibat pembulatan). Setiap entry menyimpan `['utility' => float, 'item' => ?array, 'prev_cost' => ?int]`.
- **Base Case:** `$dp[0][0] = ['utility' => 0.0, 'item' => null, 'prev_cost' => null]`.
- **Persamaan Transisi (Recurrence Relation):**
  - Jika kategori $k$ boleh dilewati (`!$isCategoryActive || ($isOptionalCategory && $allowAutoSelectiveSkip)`):
    $$DP[k][w] = \max\left(DP[k][w],\; DP[k-1][w]\right)$$
  - Untuk setiap item $j \in C_k$ jika kategori $k$ aktif dan $w + p_{kj} \le B$:
    $$DP[k][w + p_{kj}] = \max\left(DP[k][w + p_{kj}],\; DP[k-1][w] + U_{kj}\right)$$
- **Pemilihan Solusi & Tie-Breaking:** Pada tahap akhir $k = 5$, dipilih $w^*$ dengan `utility` tertinggi; jika selisih utilitas $< 0{,}0001$, dipilih `cost` yang lebih rendah (`$cost < $bestCost`).
- **Backtracking:** Melacak mundur dari $k = 5$ ke $k = 1$ menggunakan pointer `prev_cost`.
- **Kasus Batas:** Anggaran di bawah `$minCoreBudget` (jumlah harga termurah kategori wajib) langsung ditolak dengan pesan `min_budget_required`. Kategori aktif yang kosong juga mengembalikan `success => false`.
- **Kompleksitas Waktu & Ruang:** Dengan $G = 5$ tahap, $m_k = |C_k|$ alternatif per kategori, $N = \sum_{k=1}^{G} m_k$, dan $S_{\max} \le B + 1$ jumlah state biaya unik yang terbentuk pada satu tahap (sparse DP):
  - **Waktu:** $O\left(\sum_{k=1}^{G} |DP[k-1]| \cdot m_k\right) \le O(N \cdot B)$ dalam kasus terburuk jika seluruh harga tersebar rapat.
  - **Ruang:** $O\left(\sum_{k=0}^{G} |DP[k]|\right) \le O(G \cdot B)$.

### Flowchart Algoritma Dynamic Programming (`optimize()`)

```mermaid
flowchart TD
    A[Mulai: Input budget B, preferensi, kategori aktif] --> B[Ambil kandidat aktif & hitung minCoreBudget, minFullBudget]
    B --> C{B < minCoreBudget?}
    C -- Ya --> D[Return Gagal + min_budget_required]
    C -- Tidak --> E[Set allowAutoSelectiveSkip = B < minFullBudget]
    E --> F["Base case: dp[0][0] = {utility: 0, prev_cost: null}"]
    F --> G[Loop tahap k = 1 s/d 5]
    G --> H{Kategori tidak aktif atau opsional & boleh skip?}
    H -- Ya --> I["Salin state dp[k-1][w] ke dp[k][w] (item = skipped)"]
    H -- Tidak --> J[Lewati langkah salin]
    I --> K{Kategori aktif?}
    J --> K
    K -- Ya --> L["Loop state w di dp[k-1] & item j di C_k: newCost = w + price_j <= B"]
    L --> M["Update dp[k][newCost] jika newUtility > dp[k][newCost].utility"]
    K -- Tidak --> N{Ada state di dp[k]?}
    M --> N
    N -- Tidak --> O[Return Gagal: tidak ada kombinasi]
    N -- Ya --> P{Masih ada tahap k < 5?}
    P -- Ya --> G
    P -- Tidak --> Q["Pilih bestCost di dp[5] dengan utility max (tie-break: cost min)"]
    Q --> R[Backtracking k = 5 turun ke 1 via prev_cost]
    R --> S[Return hasil paket optimal, total harga, sisa budget, utilitas]
```

**Penjelasan Bahasa Sederhana:** Algoritma memecah pemilihan paket menjadi 5 langkah kategori. Pada setiap langkah, sistem mencatat kombinasi termurah dan terbaik untuk setiap total harga yang mungkin hingga tidak melewati anggaran, lalu menelusuri balik dari langkah terakhir untuk mendapatkan menu terpilih.  
**Penjelasan Akademik:** Metode ini menerapkan *forward stage-by-stage Dynamic Programming* berbasis Prinsip Optimalitas Bellman pada tabel state *sparse* berindeks biaya diskret dalam satuan Rupiah, sehingga menjamin solusi global optimal dalam sub-ruang kelayakan yang didefinisikan oleh kendala anggaran dan kendala seleksi kategori.

---

## 15. Alur Sistem Rekomendasi

### Flowchart & Sequence Diagram End-to-End

```mermaid
sequenceDiagram
    actor User as Pelanggan / Admin
    participant UI as Browser (/packages atau /admin/recommender)
    participant Ctrl as PackageController / AdminController
    participant Opt as PackageOptimizerService
    participant DB as Database (menus, wsm_calculation_results, templates)

    User->>UI: Input anggaran, porsi, kategori/layanan
    UI->>Ctrl: POST /api/packages/optimize(-nasi-box / -snack)
    Ctrl->>Ctrl: Validasi input request
    Ctrl->>Opt: Panggil optimize() / optimizeNasiBox() / optimizeSnack()
    Opt->>DB: Ambil menu aktif & utility_score (WSM)
    DB-->>Opt: Kandidat menu & skor utilitas
    Opt->>Opt: Jalankan Dynamic Programming + Backtracking
    Opt-->>Ctrl: Hasil paket optimal, sisa anggaran, trace, runtime
    Ctrl-->>UI: JSON Response (HTTP 200 / 422)
    UI-->>User: Tampilkan kartu menu, total harga, tombol pesan
```

---

## 16. Simulasi Perhitungan Aktual

> **Label: Skenario Pengujian** — Karena data HPP dan transaksi riil Adelia Catering belum tersedia di workspace, simulasi ini menggunakan 8 menu aktual dari `MenuSeeder.php` / `MenuComponentSeeder.php` + 2 snack (`Roti Buttercream` Rp 3.500 utilitas 72,5; `Roti Boy` Rp 3.800 utilitas 80,0) dengan data HPP & transaksi pengujian yang dieksekusi langsung oleh `PopularityCalculatorService` dan `PackageOptimizerService`.

### Skenario Pengujian 1: Anggaran Rp 19.000 (`B < minFullBudget` = Rp 26.500)
- `minCoreBudget` = Rp 4.000 (`Nasi Putih Pulen Wangi`) + Rp 15.000 (`Ayam Bakar Bumbu Rujak`) = **Rp 19.000**.
- Karena `19.000 < 26.500`, `allowAutoSelectiveSkip = true` (kategori opsional boleh dilewati).
- DP memilih: **Nasi Putih Pulen Wangi** (Rp 4.000, $U=55{,}94$) + **Ayam Bakar Bumbu Rujak** (Rp 15.000, $U=78{,}71$), sedangkan `lauk_pendamping`, `sayur`, dan `snack` dilewati.
- **Total Harga:** Rp 19.000 | **Sisa Anggaran:** Rp 0 | **Total Utilitas:** `134,65` | **Estimasi Laba:** Rp 7.300.

### Skenario Pengujian 2: Anggaran Rp 25.000 (`B < minFullBudget`)
- DP memilih: **Nasi Putih Pulen Wangi** (Rp 4.000, $U=55{,}94$) + **Ayam Bakar Bumbu Rujak** (Rp 15.000, $U=78{,}71$) + **Roti Boy** (Rp 3.800, $U=80{,}00$).
- **Total Harga:** Rp 22.800 | **Sisa Anggaran:** Rp 2.200 | **Total Utilitas:** `214,65` | **Estimasi Laba:** Rp 9.000.

### Skenario Pengujian 3: Anggaran Rp 35.000 (`B >= minFullBudget`)
- DP memilih lengkap 5 kategori: **Nasi Putih Pulen Wangi** (4.000) + **Ayam Bakar Bumbu Rujak** (15.000) + **Tempe Orek Manis Kering** (3.500, $U=42{,}90$) + **Tumis Buncis Jagung Manis** (4.000, $U=39{,}60$) + **Roti Boy** (3.800, $U=80{,}00$).
- **Total Harga:** Rp 30.300 | **Sisa Anggaran:** Rp 4.700 | **Total Utilitas:** `297,15` | **Estimasi Laba:** Rp 12.400.

---

## 17. Validasi Optimalitas Algoritma

Pengujian dilakukan pada audit ini menggunakan fungsi aktual `PackageOptimizerService::optimize()` dibandingkan dengan `PackageOptimizerService::solveSmckpBruteForce()` pada subset 10 menu (2 menu per kategori) di lingkungan SQLite `:memory:` terisolasi:

| Skenario | Anggaran (Rp) | Hasil DP (Item Terpilih) | Harga DP (Rp) | Utilitas DP | Utilitas Exhaustive Search | Selisih | Validitas Anggaran | Validitas Kategori | Status |
|---|---|---|---|---|---|---|---|---|---|
| 1 | 15.000 | Gagal (`< minCoreBudget`) | 0 | 0,00 | 0,00 | 0,00 | Valid | Valid | `PASS` |
| 2 | 19.000 | Karbo + Lauk Utama (3 skip) | 19.000 | 134,65 | 134,65 | 0,00 | Valid ($\le B$) | Valid (SMCKP) | `PASS` |
| 3 | 22.000 | Karbo + Lauk Utama (3 skip) | 19.000 | 134,65 | 134,65 | 0,00 | Valid ($\le B$) | Valid (SMCKP) | `PASS` |
| 4 | 25.000 | Karbo + Lauk Utama + Snack | 22.800 | 214,65 | 214,65 | 0,00 | Valid ($\le B$) | Valid (SMCKP) | `PASS` |
| 5 | 30.000 | 5 kategori (Roti Buttercream) | 30.000 | 289,65 | 289,65 | 0,00 | Valid ($\le B$) | Valid (5 item) | `PASS` |
| 6 | 35.000 | 5 kategori (Roti Boy) | 30.300 | 297,15 | 297,15 | 0,00 | Valid ($\le B$) | Valid (5 item) | `PASS` |
| 7 | 40.000 | 5 kategori (Roti Boy) | 30.300 | 297,15 | 297,15 | 0,00 | Valid ($\le B$) | Valid (5 item) | `PASS` |

**Catatan Kritis Optimalitas:**
- Seluruh 7 skenario pada subset uji menghasilkan `Selisih = 0,00`, deterministik, bebas overbudget, dan bebas dari scaling/pembulatan harga.
- **Batas Cakupan & Pengecualian Teoretis:** Pada metode `optimize()`, karena `$allowAutoSelectiveSkip` bernilai `false` saat `budget >= minFullBudget`, apabila terdapat kasus di mana melewatkan kategori opsional memungkinkan peningkatan item kategori wajib (`karbohidrat`/`lauk_utama`) dengan lonjakan utilitas yang lebih besar daripada utilitas kategori opsional yang dilewati, `optimize()` tidak akan mengevaluasi cabang *skip* tersebut (berbeda dengan `optimizeNasiBox()` dan `solveSmckpBruteForce()` yang selalu mengizinkan *skip* pada kategori opsional).

---

## 18. Pengujian dan Performa Sistem

### A. Hasil Pengujian yang Dijalankan pada Audit Ini (`VERIFIED`)
Eksekusi `php artisan test` (PHPUnit 10.5.63, PHP 8.2.12, SQLite `:memory:`):
- **Total:** `14 passed (68 assertions)` dalam `36.82s`.
  - `Tests\Unit\ExampleTest`: 1 pass.
  - `Tests\Unit\SmckpAndDpTest`: 3 pass (`dp_matches_brute_force_enumeration_on_small_dataset`, `smart_snack_optimizer_allows_repeated_quantities_within_20k_budget`, `smart_nasi_box_optimizer_5_million_for_100_boxes_replace_and_recalculate`).
  - `Tests\Unit\WsmServiceTest`: 4 pass (validasi bobot negatif, $\sum w \neq 1$, dataset kosong, missing HPP, tanpa transaksi, laba negatif).
  - `Tests\Feature\ExampleTest`: 1 pass.
  - `Tests\Feature\WebsiteEndpointsTest`: 5 pass (halaman publik, pencarian/filter katalog, proteksi auth admin, penolakan `midtrans_order_id` mismatch, respons chatbot).
- **Pengujian Simulasi Audit (`simulate_audit.php`):** Runtime `PackageOptimizerService::optimize()` pada 10 menu (5 kategori) untuk anggaran Rp 15.000 – Rp 40.000 berkisar antara **2,01 ms hingga 4,98 ms**.

### B. Pengujian yang Belum Dilakukan (`NOT IMPLEMENTED` / `NOT VERIFIED`)
- Uji performa pada skala dataset penuh (166+ menu dan 3 tahun transaksi riil).
- Uji sensitivitas bobot WSM ($w_1, w_2$) secara sistematis.
- Black Box Testing formal (dokumen tabel skenario & hasil) serta User Acceptance Testing (UAT) dengan pemilik/pelanggan Adelia Catering.
- Pengujian UI/UX langsung di browser lokal Laragon (`NOT VERIFIED` dalam audit ini).

---

## 19. Dokumentasi Antarmuka

Pemeriksaan dilakukan melalui source code Blade (tampilan visual live di browser berstatus `NOT VERIFIED`):

| Halaman | Route | Aktor | Hubungan dengan Algoritma Penelitian | Status Fungsionalitas |
|---|---|---|---|---|
| Landing Page | `/` | Pelanggan | Pintu masuk ke katalog dan simulator paket | `VERIFIED` (code) |
| Katalog Menu | `/menu` | Pelanggan | Menampilkan menu, harga, kategori, sort popularitas (`popularity_score`) | `VERIFIED` (code) |
| Smart Optimizer | `/packages` | Pelanggan | Antarmuka utama SMCKP + DP (Nasi Box & Snack Box), slider budget, mode total anggaran, & add-to-cart | `VERIFIED` (code) |
| Checkout & Tracking | `/checkout`, `/tracking` | Pelanggan | Validasi harga server, Midtrans Snap, pelacakan status | `VERIFIED` (code) |
| Dashboard & Laporan | `/admin/dashboard`, `/admin/reports/sales` | Admin | KPI transaksi online, prediksi SMA, export CSV | `VERIFIED` (code) |
| Manajemen Menu & HPP | `/admin/menus`, `/admin/hpp` | Admin | Input harga jual & HPP aktual per porsi | `VERIFIED` (code) |
| Data Transaksi | `/admin/historical-sales` | Admin | Import CSV transaksi historis (langsung & bertahap) | `VERIFIED` (code) |
| Bobot & Popularitas | `/admin/weights` | Admin | Konfigurasi $\alpha, \beta, w_1, w_2$ & eksekusi WSM | `VERIFIED` (code) |
| Pengujian Algoritma | `/admin/algorithm-test` | Admin | Pengujian batch multi-anggaran SMCKP + DP | `VERIFIED` (code) |

---

## 20. Kesesuaian Judul dan Outline

> **Catatan:** File outline skripsi asli dari kampus tidak tersedia di workspace, sehingga perbandingan dilakukan terhadap **rancangan penelitian yang disetujui** pada konteks penelitian dan dibandingkan dengan dokumen internal `KONSEP_SKRIPSI_ADELIA_CATERING.md`.

| No. | Komponen Judul / Rancangan | Implementasi Aktual | Bukti File | Status | Ketidaksesuaian |
|---|---|---|---|---|---|
| 1 | Sistem rekomendasi | Tersedia di `/packages`, `/api/chatbot`, `/admin/recommender` | `PackageController.php`, `ChatbotController.php` | `VERIFIED` | - |
| 2 | Rekomendasi paket menu | 3 mode (`optimize`, `optimizeNasiBox`, `optimizeSnack`) | `PackageOptimizerService.php` | `VERIFIED` | Perlu penegasan ruang lingkup 3 mode |
| 3 | Website | Aplikasi web Laravel 10 + Blade + Tailwind | `routes/web.php`, `resources/views/` | `VERIFIED` | - |
| 4 | Objek Adelia Catering | Branding & profil usaha terpasang | `home.blade.php`, `ChatbotController.php` | `PARTIAL` | Data transaksi & HPP riil belum ada di repo |
| 5 | Weighted Sum Model (WSM) | Terimplementasi di `PopularityCalculatorService` | `PopularityCalculatorService.php#L170` | `VERIFIED` | `optimize()` mengabaikan bobot dinamis jika `utility_score` sudah tersimpan |
| 6 | Popularitas menu | Volume $Q_i$ & frekuensi $F_i$ per layanan | `PopularityCalculatorService.php#L150-L154` | `VERIFIED` | Belum ada dataset transaksi riil |
| 7 | Keuntungan menu | Selisih `price - hpp` | `Menu.php#L40-L47`, `PopularityCalculatorService.php#L157` | `VERIFIED` | Tidak ada data HPP riil di `MenuSeeder` |
| 8 | HPP | Input manual admin (`menus.hpp` / `menu_hpp_histories`) | `AdminController::bulkUpdateHpp` | `PARTIAL` | Rincian bahan baku di `menu_hpp_components` belum punya UI CRUD |
| 9 | SMCKP | `optimizeNasiBox()` (murni), `optimizeSnack()` (bounded), `optimize()` (kondisional) | `PackageOptimizerService.php` | `PARTIAL` | `optimize()` memaksa kategori opsional jika `budget >= minFullBudget` |
| 10 | Dynamic Programming | Forward DP sparse per tahap + backtracking | `PackageOptimizerService.php` | `VERIFIED` | - |
| 11 | Kendala anggaran pelanggan | `newCost <= budget` tanpa scaling harga | `PackageOptimizerService.php` | `VERIFIED` | - |
| 12 | Kategori menu opsional | `lauk_pendamping`, `sayur`, `snack` opsional; atau via `is_required` template | `PackageOptimizerService.php` | `PARTIAL` | Kondisi `allowAutoSelectiveSkip` di `optimize()` |
| 13 | Maksimal satu menu per kategori | Berlaku pada `optimize()` dan `optimizeNasiBox()` | `PackageOptimizerService.php` | `VERIFIED` | `optimizeSnack()` mengizinkan `qty > 1` |
| 14 | Maksimalisasi total utilitas | Fungsi tujuan $\max \sum U$ | `PackageOptimizerService.php` | `VERIFIED` | - |
| 15 | Pemanfaatan data transaksi | `fetchSalesStats()` dari `historical_transaction_details` / `historical_sales` | `PopularityCalculatorService.php#L296` | `PARTIAL` | Data di workspace baru simulasi |
| 16 | Penyajian hasil rekomendasi | Kartu bento, total harga, sisa budget, trace | `packages/index.blade.php` | `VERIFIED` | - |
| 17 | Pengujian optimalitas | Unit test `SmckpAndDpTest` membandingkan DP vs `solveSmckpBruteForce` | `tests/Unit/SmckpAndDpTest.php` | `VERIFIED` | Di `/admin/algorithm-test` belum ada pembanding Brute Force |

---

## 21. Validasi Research Gap dan Novelty

| Komponen Research Gap | Solusi yang Direncanakan | Implementasi Aktual | Bukti | Status | Risiko Klaim Akademik |
|---|---|---|---|---|---|
| Integrasi popularitas & keuntungan secara bersamaan | WSM ($U_i = w_1 P_i + w_2 K_i$) | Terimplementasi lengkap dengan normalisasi Min-Max | `PopularityCalculatorService.php` | `VERIFIED` | Rendah jika data riil segera dimasukkan |
| Kategori opsional & kendala anggaran pelanggan | Model SMCKP | Terimplementasi penuh di `optimizeNasiBox()`, kondisional di `optimize()` | `PackageOptimizerService.php` | `PARTIAL` | Sedang: penguji dapat mengkritisi `allowAutoSelectiveSkip` pada `optimize()` |
| Optimasi kombinatorial eksak | Dynamic Programming + Backtracking | Terimplementasi & lolos uji banding Brute Force | `PackageOptimizerService.php`, `SmckpAndDpTest.php` | `VERIFIED` | Rendah |
| Objek katering Adelia Catering | Dataset transaksi riil & HPP aktual | Belum ada dataset riil di workspace | `database/seeders/`, `storage/app/` | `NOT IMPLEMENTED` | **Tinggi**: tidak boleh mengklaim hasil evaluasi bisnis riil sebelum data masuk |

---

## 22. Informasi Pendukung BAB I

### A. Latar Belakang Masalah
- **Fakta Terverifikasi dari Sistem & Dokumentasi:** Adelia Catering Jepara menawarkan beragam menu makanan utama (nasi box, berkat, tumpeng, paket acara) dan lebih dari seratus varian snack/roti (`166` item pada `MenuSeeder.php`). Aplikasi telah menyediakan mesin optimasi paket otomatis berbasis anggaran pelanggan.
- **Argumentasi Teknis (dari Rancangan Penelitian):** Pelanggan sering datang dengan anggaran terbatas dan kesulitan menyusun kombinasi menu, sementara penyusunan paket secara manual oleh pengelola berisiko memakan waktu dan kurang mempertimbangkan keseimbangan antara menu yang paling diminati pelanggan (popularitas) dan menu yang memberikan margin keuntungan sehat (Harga Jual - HPP).
- **Hal yang Perlu Dikonfirmasi:** Data empiris wawancara dengan pemilik mengenai kendala penyusunan paket manual serta ketersediaan catatan transaksi dan HPP.

### B. Penegasan Istilah (Sesuai Implementasi Aktual)
- **Sistem Rekomendasi:** Modul perangkat lunak pada Laravel (`PackageOptimizerService`) yang menghasilkan kombinasi menu berdasarkan anggaran, preferensi, dan nilai utilitas.
- **Paket Menu:** Kombinasi hidangan dari beberapa kelompok komponen (`karbohidrat`, `lauk_utama`, `lauk_pendamping`, `sayur`, `snack` atau `package_templates`).
- **Popularitas Menu:** Skor $[0, 100]$ hasil gabungan terbobot volume porsi terjual ($Q_i$) dan frekuensi transaksi unik ($F_i$).
- **HPP (Harga Pokok Produksi):** Biaya produksi per porsi menu (`menus.hpp` / `menu_hpp_histories.total_hpp`) yang diinput pengelola.
- **Keuntungan:** Selisih antara harga jual menu dan HPP per porsi ($\Pi_i = \text{Harga Jual}_i - \text{HPP}_i$).
- **Normalisasi:** Transformasi $Q_i/Q_{\max}$, $F_i/F_{\max}$ (untuk popularitas), dan Min-Max $(\Pi_i - \Pi_{\min})/(\Pi_{\max} - \Pi_{\min})$ (untuk keuntungan) ke skala $[0, 1]$.
- **Weighted Sum Model (WSM):** Metode penjumlahan terbobot $U_i = 100 \times (w_1 R_{\text{pop},i} + w_2 R_{\text{laba},i})$.
- **SMCKP:** Model optimasi kombinatorial dengan maksimal satu item per kategori dan opsi melewati kategori opsional.
- **Dynamic Programming (DP):** Algoritma optimasi bertahap berbasis state biaya diskret dan *backtracking*.
- **Anggaran Pelanggan:** Batas biaya maksimum per box atau total acara yang diinput pengguna.
- **Utilitas & Optimalitas:** Nilai kelayakan gabungan menu ($U_i$) dan jaminan tercapainya total utilitas maksimum tanpa melampaui anggaran.

### C. Batasan Masalah (Berdasarkan Implementasi Aktual)
- Kriteria utilitas hanya mencakup **popularitas historis** dan **keuntungan (Harga Jual - HPP)**; belum memperhitungkan alergi pelanggan, pembatasan nutrisi/diet medis, ketersediaan stok bahan real-time, maupun biaya ongkos kirim ke dalam perhitungan DP.
- Perhitungan DP dalam website memisahkan layanan **Nasi Box** dan **Snack Box**, dengan batas validasi anggaran API `/api/packages/optimize` sebesar Rp 5.000 – Rp 100.000 per porsi dan jumlah box 1 – 5.000 porsi.
- Sistem pembayaran menggunakan **Midtrans Snap** (sandbox/production) dengan skema DP 30%, DP 50%, dan Lunas 100%.

### D. Rumusan Masalah & Tujuan Penelitian
Rumusan masalah yang tercantum pada `KONSEP_SKRIPSI_ADELIA_CATERING.md` (baris 40–43) sudah selaras dengan judul baru (WSM, popularitas & HPP, SMCKP dengan kategori opsional, Dynamic Programming, dan pengujian). Namun bagian **Tujuan Penelitian** pada dokumen konsep tersebut (baris 50–53) masih menyebut **CRISP-DM** dan **MCKP**, sehingga perlu diselaraskan dengan rumusan masalah saat menyusun BAB I.

### E. Manfaat Penelitian
- **Teknik Informatika:** Penerapan terintegrasi WSM + SMCKP + Dynamic Programming pada domain e-commerce katering.
- **Pemilik Adelia Catering:** Alat bantu penyusunan paket cepat berbasis data tanpa mengorbankan margin keuntungan (setelah data HPP & transaksi riil diinput).
- **Pelanggan:** Memperoleh rekomendasi paket transparan sesuai batas anggaran.
- **Peneliti Selanjutnya:** Referensi pengembangan model dengan penambahan kendala nutrisi, preferensi alergi, atau stok bahan baku.

---

## 23. Informasi Pendukung BAB II

Teori yang relevan langsung dengan implementasi aktual untuk diuraikan di BAB II:
1. **Sistem Rekomendasi** (*Knowledge-Based / Utility-Based Recommender*) -> `PackageOptimizerService.php`.
2. **Harga Pokok Produksi (HPP) & Keuntungan** -> `Menu.php`, `menu_hpp_histories`.
3. **Normalisasi Data (Rasio Maksimum & Min-Max Normalization)** -> `PopularityCalculatorService.php`.
4. **Weighted Sum Model (WSM)** -> `PopularityCalculatorService.php`.
5. **Knapsack Problem, MCKP, dan Selective MCKP (SMCKP)** -> `PackageOptimizerService.php`.
6. **Dynamic Programming (Prinsip Optimalitas Bellman & Backtracking)** -> `PackageOptimizerService.php`.
7. **Teknologi Web (Laravel MVC, MySQL, Midtrans Snap)** -> `routes/web.php`, `FrontController.php`.
8. **Metode Pengujian (Unit Testing, Feature/Black-Box Testing, Brute Force Validation)** -> `tests/`, `SmckpAndDpTest.php`.

---

## 24. Informasi Pendukung BAB III

- **Pendekatan & Jenis Penelitian:** Penelitian rekayasa perangkat lunak / eksperimental terapan (*applied research*).
- **Metode Pengembangan Sistem:** Rancangan penelitian menetapkan **Waterfall**, namun tidak ditemukan artefak dokumentasi proses Waterfall formal (seperti SRS atau jadwal sprint/tahapan historis) di workspace; sedangkan `KONSEP_SKRIPSI_ADELIA_CATERING.md` sempat mencantumkan **CRISP-DM** untuk pengolahan data. Untuk konsistensi BAB III, gunakan **Waterfall** sesuai rancangan yang disetujui untuk pengembangan sistem, dan jelaskan tahapan pengolahan data (preprocessing $\to$ WSM $\to$ SMCKP $\to$ DP) secara eksplisit.
- **Metode Pengumpulan Data:** Studi literatur (15 artikel ilmiah yang dimiliki peneliti) + wawancara/observasi (belum terdokumentasi di workspace, perlu dilengkapi).
- **Teknik Pengujian:** Unit Test (`WsmServiceTest`, `SmckpAndDpTest`), Feature Test (`WebsiteEndpointsTest`), dan uji validasi optimalitas DP vs *Brute Force*.

---

## 25. Kekurangan dan Risiko Penelitian

| No. | Temuan | Bukti | Tingkat Prioritas | Dampak terhadap Penelitian | Rekomendasi Perbaikan |
|---|---|---|---|---|---|
| 1 | Tidak ada dataset transaksi riil 3 tahun & HPP aktual di workspace | `database/seeders/`, `storage/app/` kosong CSV | `CRITICAL` | Klaim penelitian berbasis data transaksi & HPP Adelia Catering belum dapat dibuktikan pada data riil | Kumpulkan CSV transaksi riil & daftar HPP dari pemilik, lalu impor melalui `/admin/historical-sales` dan `/admin/hpp` |
| 2 | `optimize()` memaksa kategori opsional saat `budget >= minFullBudget` | `PackageOptimizerService.php#L612, L628` | `HIGH` | Pada kondisi tertentu, kombinasi yang melewati kategori opsional demi menaikkan lauk utama terlewat | Izinkan opsi *skip* pada semua kategori opsional tanpa syarat `$budget < $minFullBudget` agar murni SMCKP |
| 3 | `formatMenuCandidate()` mengabaikan bobot dinamis jika `utility_score` sudah ada | `PackageOptimizerService.php#L940` | `HIGH` | Uji sensitivitas bobot $(w_1, w_2)$ melalui `/admin/algorithm-test/run` tidak memengaruhi hasil | Hitung ulang utilitas menggunakan `$wPopularity` dan `$wProfit` saat parameter bobot dikirim |
| 4 | Inkonsistensi dokumen konsep lama (`CRISP-DM` & `MCKP`) dengan judul (`SMCKP` & `Waterfall`) | `KONSEP_SKRIPSI_ADELIA_CATERING.md` | `HIGH` | Membingungkan penyusunan BAB I & III jika dipakai mentah | Gunakan laporan audit ini sebagai acuan utama; perbarui dokumen konsep |
| 5 | `HistoricalImportService::parseRowWithMapping()` tidak cocokkan substring, berbeda dari legacy importer | `HistoricalImportService.php#L553` | `MEDIUM` | Nama menu CSV yang sedikit berbeda ejaannya menghasilkan `menu_id = null` | Samakan aturan normalisasi/pemetaan nama menu sebelum import |
| 6 | Tampilan `/admin/algorithm-test` belum menampilkan pembanding Brute Force | `resources/views/admin/algorithm_test/index.blade.php` | `MEDIUM` | Pembuktian optimalitas di UI admin belum terlihat langsung | Tambahkan kolom perbandingan DP vs Brute Force untuk dataset kecil |
| 7 | Ketidakkonsistenan kontak placeholder di `ChatbotController` vs `FrontController` & gambar Unsplash di `home.blade.php` | `ChatbotController.php#L459`, `FrontController.php#L118` | `LOW` | Mengurangi profesionalitas tampilan objek penelitian | Ganti kontak dan foto hero dengan aset resmi Adelia Catering |

---

## 26. Informasi yang Masih Harus Dikonfirmasi

Daftar pertanyaan wawancara terarah untuk pemilik Adelia Catering:

1. **Profil & Sejarah Usaha:** Tahun berdiri, lokasi operasional resmi di Jepara, kapasitas produksi harian maksimal, dan kontak resmi usaha. *(Untuk BAB I & BAB III)*
2. **Proses Penyusunan Paket Saat Ini:** Bagaimana cara menentukan isi paket menu ketika ada pelanggan datang dengan anggaran tertentu (misal Rp 25.000/box untuk 100 porsi)? Berapa lama waktu yang dibutuhkan secara manual? *(Untuk Latar Belakang BAB I)*
3. **Permasalahan Pelanggan & Pengelola:** Seberapa sering pelanggan bingung memilih menu atau meminta penyesuaian anggaran, dan apakah pernah terjadi kesalahan estimasi margin keuntungan? *(Untuk Latar Belakang BAB I)*
4. **Data Transaksi Penjualan:** Apakah tersedia catatan nota/rekap penjualan (buku/Excel/POS) minimal 1–3 tahun terakhir beserta tanggal, nama menu, dan jumlah porsi? *(Untuk BAB III & Pengolahan Data)*
5. **Data HPP & Penentuan Harga Jual:** Bagaimana cara menghitung HPP tiap menu (apakah sudah termasuk bahan baku, kemasan/dus, gas/listrik, dan tenaga kerja)? *(Untuk BAB I, BAB III, & Modul HPP)*
6. **Penentuan Bobot $(w_1, w_2)$ & $(\alpha, \beta)$:** Menurut pengelola, seberapa besar prioritas antara menu yang paling laris dibanding menu yang paling menguntungkan? *(Untuk Justifikasi Bobot WSM di BAB III)*
7. **Aturan Kategori Wajib & Opsional:** Dalam satu paket Nasi Box, komponen apa saja yang wajib ada dan mana yang boleh dilewati jika anggaran terbatas? Serta aturan isi minimum/maksimum Snack Box. *(Untuk Validasi Model SMCKP di BAB III)*

---

## 27. Matriks Bukti Audit

| ID Bukti | Klaim / Informasi | Path File | Fungsi / Nomor Baris | Jenis Bukti | Status Verifikasi |
|---|---|---|---|---|---|
| `EV-01` | Stack Laravel 10, PHP ^8.1, Midtrans ^2.6 | `composer.json` | L7–L14 | Dokumentasi/Config | `VERIFIED` |
| `EV-02` | Route publik, optimizer, chatbot, dan admin auth | `routes/web.php` | L8–L96 | Source code | `VERIFIED` |
| `EV-03` | Rumus Popularitas ($Q_i/Q_{\max}, F_i/F_{\max}$), Min-Max Profit, & WSM | `app/Services/PopularityCalculatorService.php` | L150–L171 | Source code | `VERIFIED` |
| `EV-04` | Penanganan `no_transactions` dan `missing_hpp` tanpa asumsi 68% | `app/Services/PopularityCalculatorService.php`, `app/Models/Menu.php` | L168–L184; L28–L47 | Source code | `VERIFIED` |
| `EV-05` | Implementasi DP Snack Box (Bounded Quantity-Extended SMCKP) | `app/Services/PackageOptimizerService.php` | `optimizeSnack()` L44–L279 | Source code | `VERIFIED` |
| `EV-06` | Implementasi DP Nasi Box (Template Replace & Recalculate) | `app/Services/PackageOptimizerService.php` | `optimizeNasiBox()` L286–L541 | Source code | `VERIFIED` |
| `EV-07` | Implementasi DP 5-Kategori & kondisi `allowAutoSelectiveSkip` | `app/Services/PackageOptimizerService.php` | `optimize()` L546–L743 (L612, L628) | Source code | `VERIFIED` |
| `EV-08` | Short-circuit `effective_utility` mengabaikan bobot dinamis `optimize()` | `app/Services/PackageOptimizerService.php` | `formatMenuCandidate()` L940 | Source code | `VERIFIED` |
| `EV-09` | Skema 22 tabel migrasi termasuk WSM & Optimization snapshots | `database/migrations/` | `2026_12_04_000001` s/d `000006` | Skema database | `VERIFIED` |
| `EV-10` | Statistik 166 menu (157 snack, 9 makanan, tanpa HPP) | `database/seeders/MenuSeeder.php`, `adelia_catering_db.sql` | Seluruh file | Dataset | `VERIFIED` |
| `EV-11` | Data transaksi historis di seeder bersifat simulasi acak | `database/seeders/HistoricalSalesSeeder.php` | L31–L45 (`rand()`) | Dataset | `VERIFIED` |
| `EV-12` | Hasil `php artisan test`: 14 passed (68 assertions) | `tests/Unit/*`, `tests/Feature/*` | Eksekusi langsung | Hasil pengujian | `VERIFIED` |
| `EV-13` | Hasil simulasi WSM & DP vs Brute Force (Selisih 0,00) | `PopularityCalculatorService`, `PackageOptimizerService` | Eksekusi in-memory | Hasil perhitungan | `VERIFIED` |
| `EV-14` | Koneksi MySQL lokal tidak dapat diakses dari sandbox | `.env` / `config/database.php` | Eksekusi `SHOW TABLES` | Observasi env | `NOT VERIFIED` |

---

## 28. Kesimpulan dan Status Kesiapan Skripsi

- **Kesiapan Perangkat Lunak (Website & Algoritma):** **SIAP DENGAN CATATAN MINOR**. Arsitektur Laravel, database ternormalisasi, algoritma WSM, SMCKP, dan Dynamic Programming sudah terimplementasi dengan baik dan lolos 14 suite unit/feature test. Perbaikan kecil disarankan pada kondisi `allowAutoSelectiveSkip` dan `formatMenuCandidate()` di `PackageOptimizerService.php`.
- **Kesiapan Data & Bukti Objek Penelitian:** **BELUM SIAP**. Peneliti wajib melengkapi **data transaksi penjualan riil**, **daftar HPP aktual**, dan **hasil wawancara pemilik Adelia Catering** sebelum mengklaim hasil evaluasi pada BAB IV.
- **Kesiapan Penyusunan BAB I–III:** **SIAP DISUSUN** dengan merujuk pada laporan audit ini serta menyelaraskan dokumen konsep lama agar konsisten menggunakan **Waterfall + WSM + SMCKP + Dynamic Programming**.

---

## 29. Lampiran Source Code Inti dan Pseudocode

### A. Pseudocode Algoritma WSM (`PopularityCalculatorService::calculateForService`)

```text
INPUT: serviceType ('snack' | 'nasi_box'), alpha, beta, w1, w2
1. Validasi alpha, beta >= 0 dan alpha + beta = 1; w1, w2 >= 0 dan w1 + w2 = 1.
2. Ambil seluruh menu aktif sesuai serviceType.
3. Agregasi total_qty (Q_i) dan total_trans (F_i) dari transaksi valid (non-cancelled, non-test).
4. Tentukan Q_max = max(Q_i), F_max = max(F_i).
5. Untuk setiap menu dengan HPP aktual != NULL: hitung Profit_i = Price_i - HPP_i; tentukan Profit_min, Profit_max.
6. Untuk setiap menu i:
   a. Jika Q_i > 0 dan F_i > 0:
      norm_pop_i = alpha * (Q_i / Q_max) + beta * (F_i / F_max)
      P_i = norm_pop_i * 100
   b. Jika HPP_i != NULL:
      norm_profit_i = (Profit_i - Profit_min) / (Profit_max - Profit_min)  [atau 1.0/0.0 jika max==min]
   c. Jika transaksi & HPP valid:
      U_i = (w1 * norm_pop_i + w2 * norm_profit_i) * 100
      status = 'valid'
   d. Selain itu: U_i = NULL, tandai status ('no_transactions' / 'missing_hpp' / 'incomplete').
7. Simpan hasil ke wsm_calculation_results dan sinkronkan cache menu_weights & menus.
```

### B. Pseudocode Dynamic Programming (`PackageOptimizerService::optimize`)

```text
INPUT: budget B, activeCategories, preference, wPopularity, wProfit
1. Ambil kandidat menu aktif dikelompokkan dalam 5 kategori (karbohidrat, lauk_utama, lauk_pendamping, sayur, snack).
2. Hitung minCoreBudget = sum(min price kategori wajib) dan minFullBudget = sum(min price semua kategori aktif).
3. Jika B < minCoreBudget: RETURN gagal.
4. allowSkip = (B < minFullBudget).
5. Inisialisasi dp[0][0] = {utility: 0.0, item: NULL, prev_cost: NULL}.
6. Untuk k = 1 sampai 5 (kategori catName):
   a. dp[k] = {}
   b. Jika catName tidak aktif ATAU (catName opsional DAN allowSkip):
      Untuk setiap (prevCost, state) di dp[k-1]:
         dp[k][prevCost] = {utility: state.utility, item: SKIPPED, prev_cost: prevCost}
   c. Jika catName aktif:
      Untuk setiap (prevCost, state) di dp[k-1]:
         Untuk setiap item di candidates[catName]:
            newCost = prevCost + item.price
            Jika newCost <= B:
               newUtil = state.utility + item.utility_score
               Jika newCost belum ada di dp[k] ATAU newUtil > dp[k][newCost].utility:
                  dp[k][newCost] = {utility: newUtil, item: item, prev_cost: prevCost}
7. Cari bestCost di dp[5] dengan utility maksimum (tie-break: cost terkecil).
8. Backtracking dari k = 5 ke 1 menggunakan prev_cost untuk menyusun paket terpilih.
9. RETURN paket terpilih, total_price, remaining_budget, total_utility, execution_time_ms.
```

---

## RINGKASAN KONTEKS UNTUK CHATGPT

Gunakan ringkasan terverifikasi berikut sebagai acuan mutlak dalam menyusun **BAB I, BAB II, dan BAB III** (jangan mengarang angka atau fitur di luar fakta ini):

1. **Judul Skripsi Resmi:** *"Pengembangan Sistem Rekomendasi Paket Menu Berbasis Web dengan SMCKP dan Dynamic Programming pada Adelia Catering."*
2. **Arsitektur & Stack Aktual:** Laravel 10 (PHP 8.2.12), MySQL (SQLite `:memory:` untuk unit testing), Tailwind CSS + Blade, Midtrans Snap (`midtrans/midtrans-php: ^2.6`), PHPUnit 10.
3. **Metode Pengembangan Sistem:** Menggunakan **Waterfall** sesuai rancangan penelitian (perhatikan bahwa file konsep lama `KONSEP_SKRIPSI_ADELIA_CATERING.md` masih memuat kata CRISP-DM dan MCKP; ikuti rancangan terbaru: **Waterfall + WSM + SMCKP + Dynamic Programming**).
4. **Perhitungan Popularitas & WSM (`app/Services/PopularityCalculatorService.php`):**
   - Dipisah per layanan (`snack` vs `nasi_box`).
   - Tingkat 1: $P_i = 100 \times [\alpha (Q_i / Q_{\max}) + \beta (F_i / F_{\max})]$, default $\alpha = 0{,}60, \beta = 0{,}40$.
   - Keuntungan per porsi: $\Pi_i = \text{Harga Jual}_i - \text{HPP}_i$ (HPP berasal dari input aktual admin; jika kosong bernilai `NULL`, tidak lagi diasumsikan 68%).
   - Normalisasi Keuntungan: Min-Max Normalization $(\Pi_i - \Pi_{\min})/(\Pi_{\max} - \Pi_{\min})$ sehingga aman terhadap laba negatif.
   - Tingkat 2 (WSM): $U_i = 100 \times (w_1 R_{\text{pop},i} + w_2 R_{\text{laba},i})$, default $w_1 = 0{,}55, w_2 = 0{,}45$.
5. **Model SMCKP & Algoritma Dynamic Programming (`app/Services/PackageOptimizerService.php`):**
   - Ada 3 metode: `optimize()` (5 kategori: `karbohidrat` & `lauk_utama` wajib; `lauk_pendamping`, `sayur`, `snack` opsional), `optimizeNasiBox()` (Template Replace & Recalculate berbasis `package_templates`), dan `optimizeSnack()` (Bounded Quantity-Extended SMCKP untuk snack box).
   - Menggunakan **Sparse Dynamic Programming** berbasis state biaya Rupiah bulat (tanpa pembulatan/scaling) + **Backtracking**.
   - Semua 14 unit & feature test (`php artisan test`) berstatus **PASS** (68 assertions), termasuk uji kesesuaian DP vs *Brute Force*.
6. **Status Data Objek Penelitian:**
   - Di workspace saat ini terdapat **166 menu** (`157` snack, `9` makanan) di `MenuSeeder.php` dan `adelia_catering_db.sql`, namun **belum ada data HPP aktual** dan **belum ada file dataset transaksi riil 3 tahun** (seeder historis yang ada masih berupa generator simulasi `rand()`).
   - Untuk penulisan BAB I–III, jelaskan metode dan alur sistem secara akurat berdasarkan implementasi kode, dan tandai bahwa data transaksi riil, data HPP, serta hasil wawancara pemilik Adelia Catering sedang/akan dikumpulkan sebagai instrumen penelitian lapangan.
