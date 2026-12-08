# LAPORAN OPTIMASI DAN VALIDASI ALGORITMA V5 — ADELIA CATERING

**Tanggal:** 7 Desember 2026  
**Judul Skripsi:** *Pengembangan Sistem Rekomendasi Paket Menu Berbasis Web dengan SMCKP dan Dynamic Programming pada Adelia Catering*  
**Database Penelitian:** `adelia_catering_research_v4` (MySQL 8.0.30, terisolasi dari `adelia_catering`)  
**Environment:** Windows 11 AMD64 (4 logical processors), PHP 8.2.12, Laravel 10.50.2, PHPUnit 10.5.63

---

## 1. Ringkasan Eksekutif

Tahap V5 berhasil mengunci baseline dataset V4 (`DATASET_FREEZE_V4.md`), memverifikasi isolasi dan integritas penuh database penelitian `adelia_catering_research_v4`, memperbaiki dua celah algoritmik kritis pada `PackageOptimizerService` (pelewatan kategori opsional SMCKP pada seluruh tingkat anggaran dan penghormatan bobot dinamis WSM), serta memvalidasi algoritma melalui pengujian **optimalitas DP vs Brute Force (34 skenario)**, **sensitivitas bobot (6 konfigurasi)**, **performa (30 pengulangan per konfigurasi)**, dan **Black Box Testing (16 skenario)**.

---

## 2. Verifikasi Integritas Database Penelitian (`research_v4`)

| Pemeriksaan | Target | `research_v4` Aktual | DB Operasional (`adelia_catering`) | Status |
|---|---|---|---|---|
| Master Katalog (`menus`) | 213 | 213 | 177 (tidak berubah) | `PASS` |
| HPP Estimasi (`is_actual=0`, `ESTIMASI_SIMULASI`) | 206 | 206 | - | `PASS` |
| Header Transaksi (`is_test=1`, `SINTETIS`) | 1.500 | 1.500 | `orders`: 4, `historical_sales`: 881 | `PASS` |
| Detail Transaksi (`SINTETIS`) | 3.198 | 3.198 (0 orphan) | - | `PASS` |
| Kalender & Paket Staging | 1.096 / 34 | 1.096 / 34 | - | `PASS` |
| WSM Penelitian (`wsm_calculation_results`) | 182 (5 `no_transactions`) | 182 (5 `NULL`) | - | `PASS` |

---

## 3. Hasil Pengujian Optimalitas DP vs Brute Force (`HASIL_PENGUJIAN_OPTIMALITAS_V5.csv`)

- **Cakupan:** **34 skenario** (`OPT-01` s/d `OPT-34`):
  - **28 skenario pembandingan langsung DP vs Brute Force** (subset Snack Box 4 kategori + Kemasan, mode campuran wajib/opsional, fixture skip saat anggaran cukup `OPT-17`, kategori kosong `OPT-18`, tie-breaking `OPT-19`, kemasan-saja ditolak `OPT-20`, utilitas nol `OPT-21`, determinisme `OPT-22/23`, perubahan bobot `OPT-24..26`, dan Nasi Box 14 paket `OPT-33/34`): seluruhnya menghasilkan **Gap = `0,0000%`** dan **100% PASS**.
  - **6 skenario skalabilitas dataset penuh Snack Box V4** (`OPT-27..32`, `163` item valid + `7` kemasan = `170` kandidat dalam `10` kelompok): DP menemukan solusi valid $\le$ anggaran dalam **0,051 ms – 13,602 ms**.

---

## 4. Hasil Pengujian Sensitivitas Bobot (`HASIL_SENSITIVITAS_BOBOT_V5.csv`)

Pengujian pada **170 kandidat Snack Box V4** ($B = \text{Rp } 20.000$):

| Konfigurasi Bobot | Total Harga (Rp) | Item | Total Norm Pop | Total Norm Profit | Estimasi Laba Kotor (Rp) | DP Time (ms) |
|---|---|---|---|---|---|---|
| `100% Pop : 0% Profit` | 20.000 | 6 | 2,5033 | 1,0333 | 2.750 | 4,668 |
| `75% Pop : 25% Profit` | 20.000 | 6 | 2,5033 | 1,0333 | 2.750 | 5,487 |
| `55% Pop : 45% Profit` | 19.900 | 5 | 2,3807 | 1,3667 | 3.050 | 6,692 |
| `50% Pop : 50% Profit` | 19.900 | 5 | 2,3807 | 1,3667 | 3.050 | 4,465 |
| `25% Pop : 75% Profit` | 19.900 | 5 | 1,5012 | 1,9334 | 3.900 | 4,574 |
| `0% Pop : 100% Profit` | 19.900 | 5 | 0,7922 | 2,1334 | 4.200 | 5,347 |

Terlihat tren jelas: peningkatan bobot keuntungan mendorong laba kotor paket naik dari **Rp 2.750** menjadi **Rp 4.200**, sementara popularitas ternormalisasi turun dari **2,5033** menjadi **0,7922**.

---

## 5. Hasil Benchmark Performa DP (`HASIL_PERFORMA_DP_V5.csv`)

Pengukuran algoritma murni (`solveSmckpGroups`, 5x warm-up + **30 pengulangan**, satuan integer Rp 1):

| Config ID | Deskripsi | Kandidat | Kategori | Anggaran (Rp) | Mean (ms) | Median (ms) | StdDev (ms) | Peak Mem (KB) |
|---|---|---|---|---|---|---|---|---|
| `PERF-01` | Snack Subset | 14 | 5 | 15.000 | 0,1515 | 0,1482 | 0,0281 | 24.576 |
| `PERF-02` | Full Snack V4 | 170 | 10 | 15.000 | 3,3780 | 3,0315 | 0,6825 | 24.576 |
| `PERF-03` | Full Snack V4 | 170 | 10 | 25.000 | 9,6961 | 8,9873 | 3,1936 | 24.576 |
| `PERF-04` | Full Snack V4 | 170 | 10 | 50.000 | 14,4626 | 14,2916 | 1,3070 | 24.576 |

---

## 6. Pengujian Otomatis (`php artisan test`) & Black Box (`HASIL_BLACKBOX_V5.csv`)

- **PHPUnit (`php artisan test`):** **17 passed (125 assertions)** dalam `6,62s`.
- **Black Box (`HASIL_BLACKBOX_V5.csv`):** 15/16 skenario `PASS`, 1 skenario (`BB-08` komponen Nasi Box V1) berstatus `PARTIAL (BLOCKED Business Data)` karena 34 paket `05_PAKET_KATALOG.csv` belum memiliki harga pengganti komponen dari pemilik.
