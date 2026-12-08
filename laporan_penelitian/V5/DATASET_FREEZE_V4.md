# DATASET FREEZE — BASELINE PENELITIAN ADELIA CATERING V4

**Tanggal Penguncian:** 7 Desember 2026  
**Versi Dataset:** V4 (`ADELIA_INTEGRASI_V4`, mempertahankan nilai transaksi & keuangan V3)  
**Lokasi Sumber:** `dataset/ADELIA_INTEGRASI_V4/`  
**Database Penelitian:** `adelia_catering_research_v4` (koneksi `research_v4`)  
**Status Sumber Data:** **SINTETIS & ESTIMASI_SIMULASI** *(Bukan data pembukuan riil Adelia Catering)*

---

## 1. Ringkasan Baseline Terkunci

| Komponen | Nilai Terkunci | Status Verifikasi |
|---|---|---|
| Master katalog | 213 | `VERIFIED` (`01_MAPPING_MENU.csv` & `research_v4.menus`) |
| HPP estimasi (`is_actual=0`) | 206 (7 tanpa HPP) | `VERIFIED` (`02_HPP_ESTIMASI.csv` & `research_v4.menu_hpp_histories`) |
| Transaksi sintetis (`is_test=1`) | 1.500 (2023: 450, 2024: 500, 2025: 550) | `VERIFIED` (`03_HEADER_TRANSAKSI.csv` & `research_v4.historical_transactions`) |
| Detail transaksi | 3.198 | `VERIFIED` (`04_DETAIL_IMPOR.csv` & `research_v4.historical_transaction_details`) |
| Kalender kapasitas | 1.096 hari (aktif: 561 hari) | `VERIFIED` (`07_KALENDER_KAPASITAS.csv` & `research_v4.research_calendar_capacities`) |
| Paket katalog staging | 34 | `VERIFIED` (`05_PAKET_KATALOG.csv` & `research_v4.research_catalog_packages`) |
| Total beban kapasitas | 263.775 | `VERIFIED` |
| Kapasitas harian maksimal | 2.500 | `VERIFIED` |
| Kapasitas puncak dataset | 2.450 (0 pelanggaran) | `VERIFIED` |
| Pendapatan sintetis | Rp 2.200.980.000 | `VERIFIED` |
| Total HPP estimasi | Rp 2.003.373.750 | `VERIFIED` |
| Surplus estimasi | Rp 121.365.400 | `VERIFIED` |
| Alternatif WSM | 182 (168 snack + 14 nasi_box) | `VERIFIED` (`06_REFERENSI_WSM.csv` & `HASIL_WSM_WEBSITE_V5.csv`) |
| Menu tanpa transaksi | 5 (`S059`, `S078`, `S081`, `S124`, `S164`) | `VERIFIED` (`data_status = no_transactions`, `utility_score = NULL`) |

---

## 2. Verifikasi SHA256 & Validasi Offline

- **`python validasi_v4.py`:** **17/17 pemeriksaan LULUS**.
- **`MANIFEST_SHA256.txt`:** **25/25 file cocok (0 mismatch)** — seluruh berkas CSV, Excel, ZIP, dan skrip di `dataset/ADELIA_INTEGRASI_V4/` tidak mengalami perubahan.

---

## 3. Aturan Penguncian & Batasan Penelitian

1. **Dilarang mengubah** transaksi sintetis, tanggal, kuantitas, harga jual katalog, HPP estimasi, `id_katalog`, maupun komposisi paket V1.
2. **Isolasi Ketat:** Data V4 hanya berada di `adelia_catering_research_v4` (`is_test=1`, `is_actual=0`, `SINTETIS`, `ESTIMASI_SIMULASI`) dan tidak boleh dicampur dengan database operasional `adelia_catering`.
3. **Keterbatasan:** Seluruh transaksi dan HPP dalam baseline ini bersifat simulasi penelitian; validasi bisnis ke pemilik Adelia Catering tetap diperlukan sebelum diklaim sebagai data empiris operasional.
