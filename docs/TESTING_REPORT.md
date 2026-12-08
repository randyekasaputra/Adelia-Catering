# TESTING REPORT — ADELIA CATERING

**Tanggal Pengujian:** 4 Desember 2026  
**Environment Test:** PHP 8.2.12, Laravel 10.50.2, PHPUnit 10.5.63 (SQLite `:memory:` terisolasi, data berlabel `TEST`).

---

## 1. Hasil Pemeriksaan Sintaks PHP (`php -l`)
Seluruh file controller dan service yang dimodifikasi lulus tanpa error sintaks:
- `app/Http/Controllers/AdminController.php` — No syntax errors detected
- `app/Http/Controllers/FrontController.php` — No syntax errors detected
- `app/Http/Controllers/PackageController.php` — No syntax errors detected
- `app/Services/PopularityCalculatorService.php` — No syntax errors detected
- `app/Services/PackageOptimizerService.php` — No syntax errors detected
- `app/Services/HistoricalImportService.php` — No syntax errors detected

---

## 2. Hasil Unit Test & Feature Test (`php artisan test`)
**Total:** `12 passed (63 assertions)`, Durasi: `1.25s`.

| Suite | Test Case | Status | Cakupan Verifikasi |
|---|---|---|---|
| `Tests\Unit\ExampleTest` | `that true is true` | PASS | Dasar PHPUnit |
| `Tests\Unit\WsmServiceTest` | `weight_validation_rejects_negative_and_non_unit_sum` | PASS | Validasi bobot negatif |
| `Tests\Unit\WsmServiceTest` | `weight_validation_rejects_sum_not_equal_to_one` | PASS | Validasi $\sum w \neq 1$ |
| `Tests\Unit\WsmServiceTest` | `wsm_empty_dataset_returns_false` | PASS | Penanganan dataset kosong |
| `Tests\Unit\WsmServiceTest` | `wsm_handles_missing_hpp_no_transactions_and_negative_profit` | PASS | HPP `NULL` (`missing_hpp`), tanpa transaksi (`no_transactions`), dan laba negatif (normalisasi Min-Max) |
| `Tests\Unit\SmckpAndDpTest` | `dp_matches_brute_force_enumeration_on_small_dataset` | PASS | Hasil DP identik 100% dengan enumerasi *Brute Force* |
| `Tests\Unit\SmckpAndDpTest` | `smart_snack_optimizer_allows_repeated_quantities_within_20k_budget` | PASS | Budget Rp 20.000, kuantitas berulang (`qty <= 2`), batas `4..6 pcs`, menu nonaktif dikecualikan |
| `Tests\Unit\SmckpAndDpTest` | `smart_nasi_box_optimizer_5_million_for_100_boxes_replace_and_recalculate` | PASS | Budget Rp 5.000.000 / 100 box = Rp 50.000/box, Replace & Recalculate, snapshot tersimpan |
| `Tests\Feature\ExampleTest` | `the_application_returns_a_successful_response` | PASS | Halaman `/` HTTP 200 |
| `Tests\Feature\WebsiteEndpointsTest` | `public_pages_load_successfully` | PASS | `/`, `/menu`, `/packages` HTTP 200 |
| `Tests\Feature\WebsiteEndpointsTest` | `menu_catalog_search_filter_and_dynamic_count` | PASS | Pencarian & filter kategori menu |
| `Tests\Feature\WebsiteEndpointsTest` | `admin_routes_require_authentication` | PASS | Proteksi autentikasi `/admin/*` |

---

## 3. Catatan Pengujian yang Belum Dijalankan
- Pengujian visual interaktif langsung melalui browser lokal (Laragon) untuk memverifikasi responsivitas desktop/tablet/mobile dan alur checkout Midtrans sandbox disarankan dijalankan langsung pada server Laragon lokal.
