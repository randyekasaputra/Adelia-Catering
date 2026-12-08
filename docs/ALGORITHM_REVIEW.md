# ALGORITHM REVIEW — WSM, SMCKP, & DYNAMIC PROGRAMMING

**Tanggal:** 4 Desember 2026  
**File yang Diaudit:**
- `app/Services/PopularityCalculatorService.php`
- `app/Services/PackageOptimizerService.php`
- `app/Models/Menu.php`

---

## 1. Audit Weighted Sum Model (WSM)

### Implementasi Saat Ini (`PopularityCalculatorService.php`)
1. **Tingkat 1 — Popularitas:**
   $$P_i = \left(0.6 \cdot \frac{Q_i}{Q_{\max}} + 0.4 \cdot \frac{F_i}{F_{\max}}\right) \times 100$$
2. **Tingkat 2 — Utilitas WSM:**
   $$U_i = w_1 \cdot P_i + w_2 \cdot (\text{ProfitScore}_i \times 100), \quad \text{default } w_1 = 0.55,\; w_2 = 0.45$$

### Temuan Masalah pada WSM
1. **Fallback Skor Palsu (`70.0`):** Menu yang tidak memiliki data transaksi historis diberi skor default `70.0` (`$menu->popularity_score ?: 70.0`). Ini mencemari ranking karena menu tanpa transaksi bisa mengalahkan menu yang benar-benar laku.
2. **Estimasi HPP Otomatis (`68%`):** `Menu::getEffectiveHppAttribute()` mengisi HPP yang kosong dengan `0.68 * price`. Jika HPP aktual belum ada, kriteria keuntungan seharusnya ditandai **belum valid**, bukan dihitung dari angka asumsi.
3. **Pencampuran Skala Snack & Nasi Box:** `$maxQty`, `$maxTrans`, dan normalisasi dilakukan lintas semua menu sekaligus, padahal volume penjualan snack (satuan kue) dan lauk nasi box tidak sebanding. WSM harus dipisah per layanan (`snack` vs `nasi_box`).
4. **Clamping Laba Negatif:** `max(0, price - hpp)` menyembunyikan menu yang rugi (HPP > harga jual) menjadi bernilai 0, dan pembagian `profit / maxProfit` gagal menangani nilai negatif secara matematis.
5. **Tidak Ada Validasi & Versioning:** Bobot belum divalidasi ketat di backend terhadap batas negatif/jumlah != 1 sebelum disimpan, dan hasil perhitungan tidak menyimpan versi konfigurasi maupun periode transaksi yang dianalisis.
6. **Penamaan UI:** Halaman `admin/weights/index.blade.php` masih melabeli proses ini `"Weighted Sum Utility (SMCKP)"`, padahal seharusnya `"Weighted Sum Model (WSM)"`.

---

## 2. Audit Selective Multiple-Choice Knapsack Problem (SMCKP)

### Implementasi Saat Ini (`PackageOptimizerService.php`)
- **Kategori Wajib ($K_{\text{wajib}}$):** `karbohidrat`, `lauk_utama` ($\sum x_{kj} = 1$).
- **Kategori Opsional ($K_{\text{opsional}}$):** `lauk_pendamping`, `sayur`, `snack` ($\sum x_{kj} \le 1$, menggunakan `createSkippedItemPlaceholder()`).

### Temuan Masalah pada SMCKP
1. **Layanan 1 (Smart Snack Optimizer):**
   - Saat hanya `snack` yang dipilih, kode masuk ke `optimizeSnackBox()` yang menggunakan **0/1 Knapsack DP** (setiap jenis snack hanya boleh dipilih 0 atau 1 kali, tanpa pengelompokan subkategori snack, tanpa dukungan kuantitas berulang, dan tanpa aturan jumlah item yang dapat dikonfigurasi admin).
   - Selain itu, `orderedItems['snack']` hanya mengisi item pertama, sementara daftar lengkap diletakkan di `snack_box_items`.
2. **Layanan 2 (Smart Nasi Box Optimizer):**
   - Saat ini belum membaca **Template Paket Nasi Box** (`package_templates`) dan aturan penggantian komponen (*Replace & Recalculate*), melainkan selalu memaksa struktur 5 kategori yang sama (`karbohidrat`, `lauk_utama`, `lauk_pendamping`, `sayur`, `snack`).
   - Tidak memfilter menu tidak aktif (`is_active`) maupun menu yang belum memiliki skor WSM valid.
3. **Formulasi Matematis:**
   - Jika snack mendukung kuantitas berulang ($x_{kj} \in \{0, 1, \dots, q_{\max}\}$), formulasi harus didokumentasikan secara jujur sebagai **Bounded / Quantity-Extended SMCKP** (atau ekspansi alternatif kuantitas per item dalam kelompok SMCKP), bukan disebut SMCKP biner standar tanpa penjelasan.

---

## 3. Audit Dynamic Programming (DP)

### Implementasi Saat Ini
- **SMCKP 5-Stage:** Menggunakan *Sparse DP* (`$dp[$k][$newCost]`) dengan *tie-breaker* biaya lebih hemat dan *backtracking* dari stage 5 ke stage 1.
- **Snack Box:** Menggunakan 1D 0/1 Knapsack DP dengan *scaling* Rp 100.

### Temuan Masalah pada DP
1. **Belum Ada Verifikasi Pembanding (Brute Force / Enumerasi):** Belum ada unit test yang membandingkan hasil DP terhadap enumerasi seluruh kombinasi valid pada dataset kecil.
2. **Belum Ada Audit Trail / Persistence:** State DP, kapasitas, transisi, dan hasil backtracking hanya dikembalikan sebagai JSON sesaat dan tidak disimpan ke tabel `optimization_runs` / `optimization_results`.
3. **Kompatibilitas Penamaan Lama:** Response masih menyertakan key `'fitness_score'` dan `'history_fitness'` (sisa penamaan Genetic Algorithm sebelumnya) yang perlu dibersihkan/distandarisasi ke terminologi DP/WSM.
