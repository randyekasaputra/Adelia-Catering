# Paket integrasi penelitian Adelia Catering V4

**SINTETIS — hanya untuk pengujian penelitian.** V4 mempertahankan V3 (1500 transaksi dan 3198 detail) tanpa mengubah kuantitas, tanggal atau nilai keuangan. ID katalog menjadi kunci stabil; alias impor hanya untuk mencegah benturan nama. Kolom menu_id_db sengaja kosong karena MySQL aktif tidak tersedia di sini.

## Cara menggunakan
1. Ekstrak ZIP ke folder `dataset/ADELIA_INTEGRASI_V4` dalam workspace Antigravity. Jangan impor langsung melalui menu admin sebelum mapping terverifikasi.
2. Buka `PROMPT_ANTIGRAVITY.md`, tempel seluruh instruksinya di Antigravity.
3. Antigravity memeriksa DB uji, dry run, mapping, impor, rekalkulasi WSM dan membuat laporan. Kirim kembali `LAPORAN_INTEGRASI_DATASET_V4.md` dan CSV hasil mapping/WSM.

## Isi
- 01–08: mapping master, HPP estimasi, header, detail, paket sumber, referensi WSM, kalender kapasitas, mapping tabel.
- 09_VALIDASI_V4.csv: 17 pemeriksaan offline lulus.
- validasi_v4.py: validasi ulang dengan Python 3 standard library, tidak mengakses DB.
- referensi_v3/: salinan CSV, workbook asli V3, master katalog V1, ZIP asli V3 dengan skrip pembangkitan.
- MANIFEST_SHA256.txt: checksum baseline dan file integrasi (kecuali file validasi yang dapat ditulis ulang).

## Batas validitas
Tiga pasangan nama ambigu dipertahankan terpisah. 7 entri tanpa HPP; 5 menu WSM tanpa transaksi. Harga tetap selama 2023–2025, biaya balik HPP, pola musiman dan faktor kapasitas adalah asumsi simulasi. Komposisi paket hanya teks katalog dan belum menyediakan harga/utilitas komponen satuan. Belum dilakukan verifikasi terhadap pemilik, database aktif, atau hasil DP. Persetujuan pembimbing untuk data sintetis tetap diperlukan. Data keuangan tidak boleh diklaim sebagai pembukuan riil.

## Acuan teknis
- https://laravel.com/docs/10.x/database
- https://laravel.com/docs/10.x/migrations
- https://laravel.com/docs/10.x/database-testing
- https://dev.mysql.com/doc/refman/8.0/en/create-table-foreign-keys.html
- Laporan audit Antigravity 5 Desember 2026 (HistoricalImportService, PopularityCalculatorService, PackageOptimizerService); pemetaan aktual harus dicek kembali.
