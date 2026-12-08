# CHANGELOG V5 — PERUBAHAN KODE DAN PENGUJIAN

**Tanggal:** 7 Desember 2026

| File | Jenis Perubahan | Penjelasan |
|---|---|---|
| `app/Services/PackageOptimizerService.php` | Modifikasi | 1) Menghapus syarat `$budget < $minFullBudget` pada `optimize()` agar kategori opsional selalu boleh dilewati pada seluruh tingkat anggaran.<br>2) Menolak solusi kosong (`empty($chosenOnly)`).<br>3) Memperbaiki `formatMenuCandidate()` agar bobot dinamis tidak tertimpa cache `effective_utility`.<br>4) Menambahkan `solveSmckpGroups()` (SMCKP standar exact DP dengan validasi `has_food` agar kemasan saja ditolak) dan memperbarui `solveSmckpBruteForce()`. |
| `tests/Unit/SmckpAndDpTest.php` | Modifikasi | Menambahkan 2 regression test: `test_optional_category_can_be_skipped_even_when_budget_allows_full_package` (fixture A1/A2/B1) dan `test_packaging_only_solution_is_rejected_and_dynamic_weights_override_cache`. |
| `laporan_penelitian/V5/*` | Baru (10 file) | Seluruh laporan, dokumentasi algoritma, freeze dataset, changelog, daftar temuan, dan 5 CSV hasil pengujian V5. |

**Catatan:** Seluruh file sumber di `dataset/ADELIA_INTEGRASI_V4/`, database operasional `adelia_catering`, `.env`, konfigurasi Midtrans, dan desain UI tidak diubah.
