# LAPORAN INTEGRASI DATASET PENELITIAN ADELIA CATERING V4

**Tanggal:** 7 Desember 2026  
**Judul Skripsi:** *Pengembangan Sistem Rekomendasi Paket Menu Berbasis Web dengan SMCKP dan Dynamic Programming pada Adelia Catering*  
**Status Keseluruhan:** **PASS (Integrasi Penelitian V4 pada MySQL `adelia_catering_research_v4`)** *(Dengan catatan batas bisnis: 34 paket `05_PAKET_KATALOG.csv` masih berstatus `TEKS_KATALOG_PERLU_MAPPING` dan 2 isu `PackageOptimizerService` dilaporkan untuk tahap optimasi berikutnya)*

---

## 1. Database Target, Status Isolasi, dan Bukti Keamanan DB Operasional

- **Database Penelitian Terpisah:** `adelia_catering_research_v4` (MySQL 8.0.30 di Laragon), diakses melalui koneksi khusus `research_v4` pada `config/database.php` (tanpa mengubah `.env` operasional maupun koneksi `mysql` produksi).
- **Verifikasi Koneksi & Migrasi:** Seluruh **26 file migrasi** dijalankan eksklusif ke `research_v4` (`php artisan migrate --database=research_v4 --force`) — **DONE**.
- **Bukti Tidak Menulis DB Operasional (`adelia_catering`):**
  - Pemeriksaan sebelum & sesudah eksekusi pada koneksi `mysql` (`adelia_catering`): `menus` tetap **177 → 177**, `orders` tetap **4 → 4**, `historical_sales` tetap **881 → 881** (0 baris berubah).
  - `.env` operasional tidak diubah.
  - Tidak ada perintah `migrate:fresh`, `truncate`, `drop`, atau `db:seed` yang dijalankan pada `adelia_catering`.
  - Seluruh data transaksi V4 ditandai `is_test = 1` dan `status_data = 'SINTETIS'`; seluruh HPP V4 ditandai `is_actual = 0` dan `provenance = 'ESTIMASI_SIMULASI'`; dan mode penelitian `PopularityCalculatorService` tidak menimpa `menus.hpp` maupun cache `menus.utility_score` / `menu_weights`.

---

## 2. Preflight & Validasi Baseline V4

- **`validasi_v4.py`:** **17/17 pemeriksaan LULUS** (213 master, 213 alias unik, 206 HPP estimasi, 1.500 header [450/500/550], 3.198 detail, 1.096 hari kalender, kapasitas puncak 2.450 $\le 2.500$, beban total 263.775, omzet Rp 2.200.980.000, WSM 182 baris + 5 tanpa transaksi, 34 paket V1).
- **Verifikasi `MANIFEST_SHA256.txt`:** **25/25 file cocok (0 mismatch)**.

---

## 3. Mapping Tabel/Kolom Aktual & 213 ID Katalog

Pemetaan skema aktual ditambahkan melalui migrasi `database/migrations/2026_12_07_000001_add_v4_research_columns_and_staging_tables.php`:

| File Sumber V4 | Tabel Target Aktual | Kunci & Aturan Mapping |
|---|---|---|
| `01_MAPPING_MENU.csv` | `menu_categories`, `menus` | Kunci stabil `menus.id_katalog` (unique); `nama_impor_unik`, `layanan_wsm`, `satuan`, `harga_max_rp`, `halaman_pdf`, `faktor_kapasitas`, `status_variant`, `provenance`; `menus.hpp` tetap `NULL` |
| `02_HPP_ESTIMASI.csv` | `menu_hpp_histories` | FK `menu_id`; `is_actual = 0`, `provenance = 'ESTIMASI_SIMULASI'`, menyimpan `ingredient_cost`, `packaging_cost`, `direct_labor_cost`, `overhead_cost`, `total_hpp`, `nonproduksi_estimasi_rp`, `surplus_estimasi_rp` |
| `03_HEADER_TRANSAKSI.csv` | `historical_import_batches`, `historical_transactions` | Unik `(invoice_no, transaction_date)` dengan `transaction_date = tanggal_acara`, `is_test = 1`, `status_data = 'SINTETIS'`, `tanggal_pesan` disimpan terpisah |
| `04_DETAIL_IMPOR.csv` | `historical_transaction_details` | FK `historical_transaction_id` & `menu_id` via `id_katalog`; unik `(historical_transaction_id, id_katalog)` sehingga 3 detail yang sebelumnya bertabrakan nama tetap tersimpan utuh |
| `05_PAKET_KATALOG.csv` | `research_catalog_packages` | Disimpan pada tabel staging terpisah agar tidak mencemari `package_templates` / `component_options` operasional |
| `07_KALENDER_KAPASITAS.csv` | `research_calendar_capacities` | Disimpan pada tabel staging terpisah (1.096 tanggal acara, batas 2.500), tidak memblokir `booking_settings` operasional |
| `06_REFERENSI_WSM.csv` | `wsm_calculation_results` | Pembanding saja (oracle); hasil website dihitung ulang oleh `PopularityCalculatorService` |

- **Tiga Pasangan Nama Ambigu (`6` entri):** `S072`/`S073` (*Cake Keju*), `S083`/`S087` (*Bolu Gulung*), dan `B04`/`B07` (*14 x 10 x 7 cm*) dipertahankan terpisah berdasarkan `id_katalog` dengan `status_variant = 'BELUM_TERVALIDASI'`.
- **Tujuh Entri Tanpa HPP:** `P009`, `P030`, `P031`, `A01`, `A02`, `A03`, `A04` (`layanan_wsm = NULL`, `ada_hpp = TIDAK`) tidak diberi angka HPP `0` dan tidak diikutkan dalam WSM.
- **File Mapping Terpisah:** Seluruh 213 `id_katalog` beserta `menu_id_db_uji` hasil uji terisolasi diekspor ke [`MAPPING_KATALOG_V4.csv`](MAPPING_KATALOG_V4.csv).

---

## 4. Hasil Dry-Run, Commit Atomik, Rekonsiliasi, & Idempotensi

| Metrik | Target V4 | Hasil Dry-Run | Hasil Commit #1 | Hasil Commit #2 (Idempotensi) | Status |
|---|---|---|---|---|---|
| Master Katalog (`menus`) | 213 | 213 | 213 inserted, 0 rejected | 0 inserted, 213 updated | `PASS` |
| HPP Estimasi (`is_actual=0`) | 206 | 206 | 206 inserted | 0 inserted, 206 updated | `PASS` |
| Header Transaksi (`SINTETIS`) | 1.500 | 1.500 | 1.500 inserted | 0 inserted, 1.500 skipped | `PASS` |
| Detail Transaksi (`SINTETIS`) | 3.198 | 3.198 | 3.198 inserted, 0 rejected | 0 inserted, 3.198 skipped | `PASS` |
| Paket Katalog (`research_catalog_packages`) | 34 | 34 | 34 upserted | 34 upserted (tetap 34 baris) | `PASS` |
| Kalender Kapasitas (`research_calendar_capacities`) | 1.096 | 1.096 | 1.096 upserted | 1.096 upserted (tetap 1.096 baris) | `PASS` |
| Detail Orphan (`menu_id IS NULL`) | 0 | 0 | 0 | 0 | `PASS` |
| Total Omzet Simulasi (Rp) | 2.200.980.000 | 2.200.980.000 | 2.200.980.000 | 2.200.980.000 | `PASS` |
| Total HPP Simulasi (Rp) | 2.003.373.750 | 2.003.373.750 | 2.003.373.750 | 2.003.373.750 | `PASS` |
| Total Surplus Estimasi (Rp) | 121.365.400 | 121.365.400 | 121.365.400 | 121.365.400 | `PASS` |
| Total Beban & Puncak Harian | 263.775 / maks 2.450 | 263.775 / 2.450 (0 pelanggaran) | Terverifikasi | Terverifikasi | `PASS` |
| Uji Rollback Batch | 0 sisa batch V4 | - | - | 3.198 detail & 1.500 header terhapus bersih | `PASS` |

---

## 5. Rekap Perbandingan 182 Baris WSM (`PopularityCalculatorService` Mode Penelitian)

Perhitungan ulang WSM dijalankan menggunakan `PopularityCalculatorService::calculateForService(..., $researchMode = true, $researchBatchId = $batchId)` dengan bobot $\alpha = 0{,}60$, $\beta = 0{,}40$, $w_1 = 0{,}55$, $w_2 = 0{,}45$ pada periode `2023-01-01` s/d `2025-12-31`:

- **Cakupan Layanan:** `168` menu `snack` + `14` menu `nasi_box` = **182 baris** (31 entri di luar `snack`/`nasi_box` tidak ikut).
- **Menu Tanpa Transaksi (`no_transactions`):** Tepat **5 menu** (`S059` Pie Susu, `S078` Bolu Ban, `S081` Bolu Gulung Pelangi, `S124` Risoles, `S164` Cheese Stick) menghasilkan `utility_score = NULL` dan `data_status = 'no_transactions'`.
- **Perbandingan vs `06_REFERENSI_WSM.csv`:**
  - Seluruh **182/182 baris** cocok dalam toleransi pembulatan (`<= 0,01` untuk skor utilitas 2 desimal, atau sama-sama `NULL` untuk 5 `no_transactions`).
  - Selisih maksimum `norm_pop`: **`0.000079`**, `norm_profit`: **`0.000044`**, dan `utility_0_100`: **`0.007714`**.
  - **Penjelasan Perbedaan Pembulatan:** `PopularityCalculatorService` membulatkan skor antara (`volume_score`, `frequency_score`, `norm_popularity`, `norm_profit`) ke 4 angka desimal (`round(..., 4)`) dan `utility_score` ke 2 desimal (`round(..., 2)`), sedangkan `06_REFERENSI_WSM.csv` menyimpan presisi penuh *floating-point*.
- **File Export WSM:** [`HASIL_WSM_WEBSITE_V4.csv`](HASIL_WSM_WEBSITE_V4.csv) (182 baris perbandingan lengkap).

---

## 6. Status Mapping Template Nasi Box & Audit Optimizer (`PackageOptimizerService`)

- **Status `05_PAKET_KATALOG.csv` (34 Paket):** Hanya berupa teks komposisi sumber V1 (`TEKS_KATALOG_PERLU_MAPPING`, `TIDAK_TERSEDIA_SEBAGAI_HARGA_SATUAN`), sehingga **belum dapat dipetakan** ke `package_templates` / `component_options` tanpa rincian harga pengganti komponen dari pemilik Adelia Catering.
- **Audit Ulang `PackageOptimizerService` (Dilaporkan untuk Tahap Berikutnya, Tidak Di-refactor pada Tahap Ini):**
  1. `optimize()` (baris 612 & 628): `allowAutoSelectiveSkip = ($budget < $minFullBudget)` memaksa kategori opsional terisi saat `budget >= minFullBudget` (perilaku MCKP, bukan pure SMCKP).
  2. `formatMenuCandidate()` (baris 940): `$menu->effective_utility ?? ...` membuat bobot dinamis `$wPopularity` dan `$wProfit` terabaikan jika `menus.utility_score` sudah terisi.
  3. `optimizeNasiBox()`: Belum dapat diuji dengan dataset V4 karena `component_options.price_adjustment` untuk 34 paket V1 belum tersedia.
  4. `optimizeSnack()`: Mengimplementasikan *Bounded Quantity-Extended SMCKP* (mengizinkan `qty > 1`), berbeda dari SMCKP standar ($\sum x_{kj} \le 1$).

---

## 7. Daftar File Kode yang Diubah/Ditambah & Hasil Pengujian

| File | Perubahan | Alasan |
|---|---|---|
| `config/database.php` | Tambah koneksi `research_v4` | Isolasi database MySQL penelitian (`adelia_catering_research_v4`) |
| `database/migrations/2026_12_07_000001_add_v4_research_columns_and_staging_tables.php` | Kolom provenance/V4 + `research_calendar_capacities` & `research_catalog_packages` | Menampung metadata V4 & memisahkan kalender/paket penelitian dari operasional |
| `app/Services/PopularityCalculatorService.php` | Tambah parameter `$researchMode` & `$researchBatchId` pada `calculateForService()` | Membaca HPP estimasi (`is_actual=0`) & batch sintetis V4 tanpa menyentuh cache/data operasional |
| `app/Services/V4ResearchImporterService.php` | Service baru (`dryRun`, `commit`, `rollback`) | Impor atomik, idempoten berbasis `id_katalog`, dan validasi kapasitas/FK |
| `tests/Feature/V4DatasetIntegrationTest.php` | Feature test integrasi V4 end-to-end | Verifikasi otomatis 1.500 header, 3.198 detail, 213 master, 206 HPP, WSM 182 baris, idempotensi, & rollback |

---

## 8. Kesimpulan & Langkah Berikutnya

- **Kesimpulan:** **PASS** — Seluruh integrasi dataset penelitian V4 (`213` master, `206` HPP estimasi, `1.500` header, `3.198` detail, `1.096` tanggal kalender, `34` paket staging, dan `182` baris rekalkulasi WSM) telah berhasil dijalankan, diverifikasi idempotensinya, dan terisolasi penuh pada database MySQL terpisah **`adelia_catering_research_v4`**, tanpa menyentuh database operasional `adelia_catering`. Selain itu, seluruh **15 suite test PHPUnit (111 assertions)** lulus pada SQLite `:memory:`.
- **Langkah Berikutnya:**
  1. Lakukan validasi bisnis langsung ke pemilik Adelia Catering terkait 3 pasangan ambigu (`S072/S073`, `S083/S087`, `B04/B07`), 7 item tanpa HPP, serta rincian harga komponen untuk 34 paket pada `05_PAKET_KATALOG.csv`.
  2. Perbaiki 2 temuan logika pada `PackageOptimizerService` (`allowAutoSelectiveSkip` dan `formatMenuCandidate()`) pada tahap optimasi berikutnya sebelum pengujian DP formal.
