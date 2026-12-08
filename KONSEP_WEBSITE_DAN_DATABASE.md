# Konsep Proyek Skripsi: Website Adelia Catering (Smart Package Optimizer)

## 1. Deskripsi & Tujuan Sistem
Website e-commerce dan pemesanan katering berbasis **Laravel (PHP)**, **MySQL**, dan **Tailwind CSS** dengan fitur unggulan **Smart Package Optimizer** untuk menyusun rekomendasi paket menu otomatis sesuai anggaran pelanggan.

- **Model Optimasi:** Selective Multiple-Choice Knapsack Problem (SMCKP)
- **Algoritma Penyelesaian:** Dynamic Programming (DP) — Sparse DP (5 tahap kategori) & 0/1 Knapsack DP (khusus mode Snack Box)
- **Fungsi Tujuan (Nilai Utilitas):** Weighted Sum Method (`u = w1 * Popularitas + w2 * ProfitScore`), dengan bobot default `w1 = 0.55` (popularitas historis) dan `w2 = 0.45` (keuntungan HPP).
- **Integrasi Pembayaran:** Midtrans Snap (DP 30%, DP 50%, atau Lunas 100%).

---

## 2. Alur Fitur Utama

### A. Sisi Pelanggan (Front-End)
1. **Katalog Menu & Detail (`/menu`, `/menu/{id}`):**
   Menampilkan menu satuan dan rekomendasi menu sejenis.
2. **Paket Katering & Smart Optimizer (`/packages`, `/packages/{slug}`):**
   - **Mode 1 (Per Box / Porsi):** Input anggaran per box (`Rp 5.000` – `Rp 100.000`).
   - **Mode 2 (Total Anggaran & Jumlah Box):** Input total anggaran acara (misal `Rp 5.000.000`) dan jumlah box (`1` – `5.000` box). Sistem menghitung `budget_per_box = floor(total_budget / portions)` dengan batas `Rp 5.000` – `Rp 100.000` per box.
   - **Komponen Menu (SMCKP):** 2 kategori inti wajib (`karbohidrat`, `lauk_utama`) dan 3 kategori opsional/selective (`lauk_pendamping`, `sayur`, `snack`) yang boleh dilewati (*skip*) jika tidak dicentang atau anggaran terbatas. Jika hanya `snack` yang dipilih, sistem beralih ke **0/1 Knapsack DP** (Snack Box).
   - **Preferensi Lauk Utama:** `all`, `ayam`, `daging`, `ikan`.
   - Hasil optimasi menampilkan daftar menu per box, harga per box, total harga untuk `N` box, sisa anggaran, dan tombol pesan yang otomatis memasukkan `qty` sesuai jumlah box ke keranjang.
3. **Checkout & Validasi Kalender (`/checkout`, `/checkout/process`):**
   - Validasi minimal hari pemesanan (`min_advance_days`, default H-3), tanggal diblokir (`blocked_dates`), dan kuota porsi harian (`max_orders_per_day`).
   - Verifikasi harga di server (anti *price tampering*) & generate token Midtrans Snap.
4. **Tracking Pesanan & Chatbot (`/tracking`, `/api/chatbot`):**
   Melacak status pesanan (`pending`, `paid`, `cooking`, `shipping`, `completed`, `cancelled`) beserta info kurir.

### B. Sisi Admin (`/admin/*`)
1. **Dashboard & Visitor Logs (`/admin/dashboard`, `/admin/visitors`):** Ringkasan order, pendapatan, dan log pengunjung.
2. **Manajemen Menu & HPP (`/admin/menus`, `/admin/hpp`):** CRUD menu, komponen kategori, kalori, dan HPP (jika kosong diestimasi *Full Costing* `68%` dari harga jual).
3. **Data Historis & Bobot Utilitas (`/admin/historical-sales`, `/admin/weights`):** Import CSV penjualan historis 3 tahun dan hitung ulang `popularity_score`, `profit_score`, dan `utility_score`.
4. **Pengujian Algoritma & Quick Recommender (`/admin/algorithm-test`, `/admin/recommender`):** Pengujian performa SMCKP + DP dan asisten rekomendasi cepat untuk admin.
5. **Manajemen Pesanan & Kalender (`/admin/orders`, `/admin/booking`, `/admin/reports/sales`):** Update status pesanan, input kurir (`driver_name`, `driver_phone`), cetak nota, atur kuota/blokir tanggal, dan ekspor laporan penjualan.

---

## 3. Skema Database Lengkap (MySQL)

### 1. `users` (Akun Admin)
- `id` (PK, bigint unsigned)
- `name` (varchar)
- `email` (varchar, unique)
- `email_verified_at` (timestamp, nullable)
- `password` (varchar)
- `remember_token` (varchar, nullable)
- `created_at`, `updated_at` (timestamp)

### 2. `menus` (Katalog Item Menu & Atribut Optimasi)
- `id` (PK, bigint unsigned)
- `name` (varchar)
- `description` (text, nullable)
- `price` (integer — harga jual / bobot biaya Knapsack)
- `hpp` (integer, default `0` — Harga Pokok Produksi)
- `calories` (integer, default `0`)
- `image` (varchar, nullable)
- `tag` (varchar, nullable)
- `popularity_score` (double, default `0`)
- `utility_score` (double, default `0` — nilai utilitas Weighted Sum)
- `category` (varchar, default `'makanan'`)
- `component_type` (varchar, default `'lauk_utama'` — nilai: `'karbohidrat'`, `'lauk_utama'`, `'lauk_pendamping'`, `'sayur'`, `'snack'`, `'paket_lengkap'`)
- `created_at`, `updated_at` (timestamp)

### 3. `historical_sales` (Data Transaksi Penjualan Historis 3 Tahun)
- `id` (PK, bigint unsigned)
- `invoice_no` (varchar, nullable, index)
- `menu_id` (FK -> `menus.id`, nullable, `nullOnDelete`)
- `menu_name` (varchar)
- `category` (varchar, default `'makanan'`)
- `qty` (integer, default `1`)
- `unit_price` (integer, default `0`)
- `total_price` (bigint, default `0`)
- `transaction_date` (date, index)
- `customer_type` (varchar, nullable — contoh: `instansi`, `hajatan`, `kantor`, `perorangan`)
- `created_at`, `updated_at` (timestamp)

### 4. `menu_weights` (Hasil Kalkulasi Popularitas, Profit HPP, & Utilitas Weighted Sum)
- `id` (PK, bigint unsigned)
- `menu_id` (FK -> `menus.id`, `cascadeOnDelete`)
- `total_qty_sold` (bigint, default `0`)
- `total_transactions` (integer, default `0`)
- `total_revenue` (bigint, default `0`)
- `hpp` (integer, default `0`)
- `profit_per_portion` (integer, default `0`)
- `frequency_score` (double, default `0`)
- `volume_score` (double, default `0`)
- `profit_score` (double, default `0`)
- `popularity_score` (double, default `0`)
- `utility_score` (double, default `0`)
- `last_calculated_at` (timestamp, nullable)
- `created_at`, `updated_at` (timestamp)

### 5. `catering_packages` (Paket Unggulan / Paket Tersimpan)
- `id` (PK, bigint unsigned)
- `package_code` (varchar, unique)
- `name` (varchar)
- `slug` (varchar, index)
- `description` (text, nullable)
- `price` (integer)
- `target_budget` (integer, default `0`)
- `fitness_score` (double, default `0`)
- `popularity_score` (double, default `0`)
- `image` (varchar, nullable)
- `is_recommended` (boolean, default `false`)
- `is_custom` (boolean, default `false`)
- `created_by` (varchar, default `'algorithm'`)
- `created_at`, `updated_at` (timestamp)

### 6. `package_items` (Relasi Item Penyusun Paket)
- `id` (PK, bigint unsigned)
- `package_id` (FK -> `catering_packages.id`, `cascadeOnDelete`)
- `menu_id` (FK -> `menus.id`, `cascadeOnDelete`)
- `component_type` (varchar)
- `qty` (integer, default `1`)
- `item_price` (integer, default `0`)
- `created_at`, `updated_at` (timestamp)

### 7. `orders` (Transaksi Pemesanan Pelanggan)
- `id` (PK, bigint unsigned)
- `customer_name` (varchar)
- `customer_wa` (varchar)
- `event_date` (datetime)
- `address` (text)
- `notes` (text, nullable)
- `payment_scheme` (varchar — `0.3`, `0.5`, atau `1`)
- `total_amount` (integer)
- `dp_amount` (integer)
- `status` (varchar, default `'pending'` — `pending`, `paid`, `cooking`, `shipping`, `completed`, `cancelled`)
- `tracking_note` (text, nullable)
- `driver_name` (varchar(100), nullable)
- `driver_phone` (varchar(30), nullable)
- `snap_token` (varchar, nullable)
- `payment_type` (varchar, nullable)
- `created_at`, `updated_at` (timestamp)

### 8. `order_items` (Detail Item Pesanan)
- `id` (PK, bigint unsigned)
- `order_id` (FK -> `orders.id`, `cascadeOnDelete`)
- `menu_id` (FK -> `menus.id`, nullable, `cascadeOnDelete`)
- `menu_name` (varchar)
- `qty` (integer)
- `price` (integer)
- `subtotal` (integer)
- `created_at`, `updated_at` (timestamp)

### 9. `booking_settings` (Pengaturan Kalender Produksi)
- `id` (PK, bigint unsigned)
- `key` (varchar, unique — `'max_orders_per_day'`, `'min_advance_days'`)
- `value` (varchar)
- `created_at`, `updated_at` (timestamp)

### 10. `blocked_dates` (Tanggal Tutup / Libur Produksi)
- `id` (PK, bigint unsigned)
- `date` (date, unique)
- `reason` (varchar, nullable)
- `created_at`, `updated_at` (timestamp)

### 11. `visitor_logs` (Statistik Pengunjung Website)
- `id` (PK, bigint unsigned)
- `session_id` (varchar(100), nullable, index)
- `ip_address` (varchar(45), nullable, index)
- `url_path` (varchar(255), default `'/'`)
- `device_type` (varchar(30), default `'Desktop'`, index)
- `os` (varchar(50), default `'Lainnya'`)
- `browser` (varchar(50), default `'Lainnya'`)
- `user_agent` (text, nullable)
- `visited_date` (date, index)
- `created_at`, `updated_at` (timestamp)

---

## 4. Relasi Antar Tabel Utama
- `menus` (1) — (N) `historical_sales`
- `menus` (1) — (1) `menu_weights`
- `catering_packages` (1) — (N) `package_items` (N) — (1) `menus`
- `orders` (1) — (N) `order_items` (N) — (0..1) `menus`
