# DAFTAR TEMUAN DAN KETERBATASAN V5

| ID | Kategori | Temuan / Keterbatasan | Status | Dampak & Rekomendasi |
|---|---|---|---|---|
| `T-01` | Data Bisnis | Seluruh 1.500 transaksi dan 206 HPP pada dataset V4 bersifat **SINTETIS / ESTIMASI_SIMULASI**, bukan pembukuan riil Adelia Catering | `NEEDS_CONFIRMATION` | Tidak boleh diklaim sebagai data empiris aktual; wajib konfirmasi pembimbing & pemilik usaha |
| `T-02` | Nasi Box V1 | `05_PAKET_KATALOG.csv` (34 paket) hanya berisi teks komposisi tanpa harga satuan/pengganti komponen | `BLOCKED` | Optimasi penggantian komponen `optimizeNasiBox()` pada data V4 ditandai `BLOCKED`; gunakan 14 paket utuh sampai harga komponen tersedia |
| `T-03` | Identitas Varian | Tiga pasangan nama ambigu (`S072/S073`, `S083/S087`, `B04/B07`) belum divalidasi pemilik | `NEEDS_CONFIRMATION` | Dipertahankan terpisah berdasarkan `id_katalog` dengan `status_variant = BELUM_TERVALIDASI` |
| `T-04` | Kapasitas Kemasan | Aturan kapasitas fisik dus/kemasan Snack Box dan kategori wajib/opsional bisnis belum dikonfirmasi pemilik | `NEEDS_CONFIRMATION` | Model Snack Box V5 memakai seluruh 9 kategori sebagai opsional + 1 kelompok kemasan opsional |
| `T-05` | Variasi Optimizer | `PackageOptimizerService::optimizeSnack()` menggunakan *Bounded Quantity-Extended SMCKP* (`qty > 1`), berbeda dari SMCKP standar | `VERIFIED` | Dipisahkan secara eksplisit dari `solveSmckpGroups()` (SMCKP standar) di dokumentasi |
| `T-06` | Hardware Benchmark | Spesifikasi model CPU & total RAM via `Get-CimInstance` terblokir di sandbox (`CimException`) | `NOT_VERIFIED` | OS (`Windows 11 AMD64`) dan jumlah logical core (`4`) terverifikasi; model CPU/RAM dicatat `NOT_VERIFIED` |
| `T-07` | Pengujian UI Browser | Pengujian visual interaktif langsung di browser Laragon dan UAT pengguna belum dijalankan pada tahap ini | `NOT_VERIFIED` | Hasil Black Box didasarkan pada PHPUnit (17 passed) dan eksekusi service langsung di `research_v4` |
