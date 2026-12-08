# DATABASE REVIEW — ADELIA CATERING

**Tanggal:** 4 Desember 2026  
**Sumber:** Audit langsung terhadap `database/migrations/` (19 file migrasi) dan `app/Models/` (11 model).

---

## 1. Tabel yang Sudah Ada Saat Ini

1. `users` — akun admin.
2. `menus` — master menu (`name`, `description`, `price`, `hpp`, `calories`, `image`, `tag`, `popularity_score`, `utility_score`, `category`, `component_type`).
3. `historical_sales` — baris transaksi historis (`invoice_no`, `menu_id`, `menu_name`, `category`, `qty`, `unit_price`, `total_price`, `transaction_date`, `customer_type`).
4. `menu_weights` — cache skor per menu (`menu_id`, `total_qty_sold`, `total_transactions`, `total_revenue`, `hpp`, `profit_per_portion`, `frequency_score`, `volume_score`, `profit_score`, `popularity_score`, `utility_score`, `last_calculated_at`).
5. `catering_packages` & `package_items` — paket unggulan & relasi komponennya.
6. `orders` & `order_items` — transaksi pemesanan pelanggan & detail item.
7. `booking_settings` & `blocked_dates` — pengaturan kapasitas harian dan blokir tanggal.
8. `visitor_logs` — log pengunjung website.
9. Tabel bawaan Laravel: `password_reset_tokens`, `failed_jobs`, `personal_access_tokens`, `migrations`.

---

## 2. Evaluasi & Celah Skema Database

| Entitas Target (Master Prompt) | Status Saat Ini | Gap / Perbaikan yang Diperlukan |
|---|---|---|
| **Users** | Ada (`users`) | Pertahankan, tambahkan kolom `role` jika diperlukan pemisahan peran. |
| **Menu Categories** | Belum ada tabel khusus | Buat `menu_categories` (mendukung kategori utama & subkategori bertingkat via `parent_id`, `slug`, `is_active`) dan relasikan `menu_category_id` pada `menus`. Tambahkan `is_active` pada `menus`. |
| **Menus** | Ada (`menus`) | Kolom `hpp` saat ini `integer default 0` — perlu diubah menjadi `nullable` agar HPP yang belum tersedia tersimpan sebagai `NULL`, bukan `0` atau asumsi `68%`. |
| **Historical Import Batches** | Belum ada | Buat `historical_import_batches` untuk menyimpan identitas file sumber, mode (`append`/`replace`), status (`draft`/`validated`/`committed`/`rolled_back`), ringkasan baris valid/duplikat/error, dan user pengimpor. |
| **Historical Transactions & Details** | Baru ada flat table `historical_sales` | Normalisasi menjadi `historical_transactions` (header invoice: `invoice_no`, `transaction_date`, `customer_type`, `status`, `import_batch_id`) dan `historical_transaction_details` (baris item: `transaction_id`, `menu_id`, `menu_name`, `qty`, `unit`, `unit_price`, `discount`, `subtotal`, `source_row_number`, `validation_status`, `error_notes`). *(Catatan: migrasi non-destruktif; data lama tetap aman).* |
| **Menu Price Histories** | Belum ada | Buat `menu_price_histories` (`menu_id`, `price`, `effective_from`, `effective_to`, `notes`) untuk melacak harga jual per periode. |
| **Menu HPP Histories** | Belum ada | Buat `menu_hpp_histories` + rincian komponen biaya (`ingredient_cost`, `packaging_cost`, `direct_labor_cost`, `overhead_cost`, `total_hpp`, `effective_from`, `effective_to`, `is_actual`) dan `menu_hpp_components` (bahan baku, jumlah, satuan, harga beli, biaya pemakaian). |
| **Package Templates & Items** | Ada `catering_packages` & `package_items` | Perluas/tambahkan `package_templates` & `package_template_items` (atau tambahkan `is_template`, `min_items`, `max_items`, `allow_replace`) agar mendukung konfigurasi komponen wajib & opsional per paket nasi box. |
| **Component Groups & Options** | Belum ada | Buat `component_groups` (wajib/opsional, `min_select`, `max_select`, `service_type`: `snack`/`nasi_box`) dan `component_options` (alternatif menu + `max_qty`, `cost_adjustment`). |
| **WSM Weight Configurations & Results** | Belum ada (hanya cache di `menu_weights`) | Buat `wsm_weight_configurations` (`name`, `service_type`, `alpha_volume`, `beta_frequency`, `w1_popularity`, `w2_profit`, `is_active`) dan `wsm_calculation_results` (menyimpan snapshot skor popularitas, laba, normalisasi, utilitas akhir, status validitas data, dan periode data per versi konfigurasi). |
| **Optimization Runs, Results & Items** | Belum ada | Buat `optimization_runs`, `optimization_results`, dan `optimization_result_items` untuk menyimpan parameter input (`service_type`, `total_budget`, `portions`, `budget_per_unit`), DP state summary, kombinasi terpilih, dan snapshot untuk pesanan (`order_items.optimization_result_id`). |
| **Orders & Order Items** | Ada (`orders`, `order_items`) | Tambahkan kolom referensi opsional `optimization_result_id` / `snapshot_json` pada `order_items` agar komposisi paket custom saat checkout tersimpan permanen. |
| **Payments** | Masih menempel di `orders` (`snap_token`, `payment_type`, `dp_amount`) | Buat tabel `payments` (`order_id`, `midtrans_order_id`, `payment_type`, `scheme`, `gross_amount`, `status`, `payload_json`, `paid_at`) sambil menjaga kompatibilitas kolom `orders` yang sudah berjalan. |

---

## 3. Aturan Integritas Migrasi
- Seluruh perubahan skema wajib menggunakan **migrasi baru yang bersifat additive/non-destruktif** (tidak memakai `migrate:fresh`, `db:wipe`, atau `TRUNCATE` pada data aktual).
- Data demo/testing harus diberi penanda atau dipisahkan ke seeder/fixture berlabel `TEST` / `DEMO` yang tidak dijalankan otomatis di produksi.
