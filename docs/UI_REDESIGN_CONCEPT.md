# KONSEP PEROMBAKAN TAMPILAN MODERN (UI/UX REDESIGN CONCEPT)
**Proyek:** Adelia Catering Smart Recommendation System  
**Tanggal:** 4 Desember 2026  
**Status:** Dokumen Konsep (Menunggu Persetujuan Sebelum Implementasi Kode)

---

## 1. Filosofi Desain & Arah Estetika
Perombakan tampilan mempertahankan identitas warna utama **Adelia Catering** (Oranye/Amber & Krem Hangat) namun ditingkatkan ke gaya **Modern Editorial Culinary & Bento UI** agar terlihat lebih bersih, elegan, terpercaya, dan nyaman digunakan di desktop, tablet, maupun smartphone.

### Prinsip Utama:
1. **Editorial Culinary Warmth:** Mengganti kesan *boxed-template* lama dengan tata letak terbuka, *whitespace* lega, dan kontras tipografi yang tegas.
2. **Bento Grid Architecture:** Mengelompokkan informasi kompleks (kontrol anggaran, hasil optimasi SMCKP+DP, metrik, dan layanan) ke dalam kartu-kartu modular yang rapi.
3. **Clarity & Trust:** Harga, sisa anggaran, rincian komponen, serta perbedaan antara **Smart Snack Optimizer** dan **Smart Nasi Box Optimizer** langsung terlihat jelas tanpa membingungkan pelanggan.
4. **Mobile-First Ergonomics:** Tombol aksi mudah dijangkau ibu jari di layar HP, tanpa elemen bertumpuk.

---

## 2. Design System (Token Visual)

### A. Palet Warna (Tetap Konsisten dengan Identitas Brand)
- **Primary Brand:** Amber / Oranye Hangat (`#D97706` / `#EA580C`) — tombol CTA utama, aksen aktif.
- **Warm Surface / Krem:** `#FAFAF9` (latar halaman), `#FDF6EE` (aksen hangat/footer), `#FFFBEB` (highlight lembut).
- **Primary Ink (Kontras Tinggi):** Slate Gelap (`#0F172A`) — judul utama, tombol sekunder/keranjang, teks penting.
- **Secondary Ink:** Slate Medium (`#475569` / `#64748B`) — deskripsi & label.
- **Semantic Status:** Emerald (`#059669`) untuk solusi optimal/hemat, Rose (`#E11D48`) untuk peringatan batas anggaran.

### B. Tipografi & Angka
- **Display / Judul:** *Playfair Display* atau *Fraunces* (memberi kesan kuliner premium & elegan).
- **UI & Body:** *Plus Jakarta Sans* / *Inter* (bersih, modern, sangat terbaca di ukuran kecil).
- **Angka Harga:** Menggunakan `tabular-nums` agar nominal Rupiah sejajar rapi saat dibandingkan.

### C. Bentuk, Border, & Elevation
- **Radius:** `rounded-2xl` (16px) untuk kartu kecil/input, `rounded-3xl` (24px) untuk container utama, `rounded-full` untuk pill navbar & chip filter.
- **Shadow & Border:** Mengurangi bayangan berat (`shadow-2xl`) dan menggantinya dengan border tipis (`border-slate-200/70`) + bayangan lembut (`0 8px 30px rgba(15, 23, 42, 0.04)`).

---

## 3. Konsep Perombakan Per Halaman

### A. Navbar (`layouts/app.blade.php`) — *Sudah Diterapkan*
- **Desktop:** *Floating Pill Navbar* di bagian atas halaman (`relative`, tidak ikut menempel saat di-scroll) dengan kontainer `rounded-full`, efek *glassmorphism*, indikator aktif *pill* oranye, dan CTA Keranjang gelap.
- **Mobile:** Header penuh yang ringkas dengan tombol keranjang dan drawer menu yang rapi.

### B. Halaman Beranda (`home.blade.php`)
1. **Modern Split Editorial Hero (Menggantikan Boxed Glass Card Lama):**
   - **Sisi Kiri:** *Eyebrow pill* lokasi/layanan, *headline* besar tipografi editorial, subheadline singkat dan jujur, serta 2 tombol CTA jelas (**Mulai Racik Paket** & **Lihat Daftar Menu**).
   - **Sisi Kanan:** Kartu visual modern (*Hero Visual Card*) menampilkan foto hidangan berkualitas tinggi + *floating mini-card* interaktif **Simulasi Cepat Anggaran** (pengguna bisa langsung pilih `Snack Box` atau `Nasi Box`, masukkan budget, lalu langsung diarahkan ke `/packages`).
2. **Bento Showcase 2 Layanan Utama:**
   - Kartu 1: **Smart Snack Optimizer** (cocok untuk rapat, pengajian, arisan; mendukung kombinasi & jumlah berulang sesuai anggaran).
   - Kartu 2: **Smart Nasi Box Optimizer** (cocok untuk acara besar; masukkan total anggaran + jumlah box, sistem pilihkan komposisi terbaik).
3. **Alur Kerja 3 Langkah (Visual Timeline Ringkas):**
   - *Langkah 1:* Tentukan Anggaran & Jumlah Box/Paket.
   - *Langkah 2:* Sistem Menghitung Kombinasi Terbaik (WSM + SMCKP + Dynamic Programming).
   - *Langkah 3:* Pesan, Pilih Skema DP/Lunas, & Lacak Pesanan Secara Real-Time.
4. *(Catatan Integritas)*: Menghapus klaim statis seperti `"data penjualan 3 tahun"` pada copywriting statis sampai data historis aktual tervalidasi di sistem.

### C. Halaman Daftar Menu (`menu.blade.php`)
1. **Compact Filter & Search Bar:**
   - Baris atas: *Pill Tabs* Kategori Utama (**Semua Menu**, **Makanan Utama**, **Snack & Jajanan**) dengan counter dinamis.
   - Baris kedua: *Chip Subkategori* yang dapat diklik langsung (`Roti`, `Donat`, `Pastry`, `Cake dan Bolu`, `Kue Basah`, `Gorengan`, `Jajanan Gurih`, `Nasi Box`, `Berkat`, `Tumpeng`, dll.).
   - Baris kontrol: Pencarian nama, rentang harga Min–Max, dan Urutkan (`Termurah`, `Termahal`, `Popularitas`).
2. **Modern Product Card:**
   - Rasio gambar seragam (`aspect-[4/3]`), *hover zoom* halus, badge subkategori di pojok kiri atas, harga dengan `tabular-nums`, dan tombol `+ Tambah` bergaya *pill* yang bersih.

### D. Halaman Paket Katering (`packages/index.blade.php`)
1. **Pemisahan Tegas 2 Layanan Optimizer:**
   - **Tab 1 — Smart Snack Optimizer:** Input anggaran per paket snack + jumlah paket, menampilkan hasil kombinasi snack lengkap dengan **foto, jumlah pcs per jenis (misal `2x Donat`, `2x Risoles`), harga satuan, total per paket, sisa anggaran, dan penjelasan singkat rekomendasi**.
   - **Tab 2 — Smart Nasi Box Optimizer:** Input total anggaran + jumlah box (misal `Rp 5.000.000` untuk `100 box`), pilih template paket, lihat hasil komposisi seragam untuk seluruh box beserta rincian *Replace & Recalculate*, harga per box, total keseluruhan, dan tombol pesan langsung sejumlah box.
2. **Katalog Paket Siap Pesan:** Kartu seragam dengan daftar komponen ringkas dan tombol *Pilih Paket* / *Detail*.

### E. Halaman Checkout, Tracking, & Admin
- **Checkout & Tracking (`checkout.blade.php`, `tracking.blade.php`):** Memperjelas *stepper* tahapan pesanan, ringkasan komponen snapshot paket custom, dan kalender ketersediaan tanggal yang kontras dan mudah dibaca di mobile.
- **Dashboard Admin (`admin/`):** Mempertahankan tata letak sidebar yang sudah familiar, dengan penyempurnaan *KPI cards* (membedakan data aktual vs status kosong), *stepper* 8 tahap pada halaman Import CSV, dan tabel WSM yang bersih.

---

## 4. Tahapan Implementasi (Jika Disetujui)
1. **Tahap 1:** Perbarui tipografi (*Plus Jakarta Sans* + *Playfair Display*) dan token desain di `layouts/app.blade.php`.
2. **Tahap 2:** Perombakan `home.blade.php` menjadi *Modern Split Editorial Hero* + *Bento Showcase 2 Layanan*.
3. **Tahap 3:** Penyempurnaan kartu produk & filter bar di `menu.blade.php`.
4. **Tahap 4:** Pemisahan UI **Smart Snack Optimizer** & **Smart Nasi Box Optimizer** di `packages/index.blade.php` agar terhubung penuh ke `/api/packages/optimize-snack` dan `/api/packages/optimize-nasi-box`.
5. **Tahap 5:** Uji responsif Desktop, Tablet, dan Mobile.
