# ALGORITHM SPECIFICATION — WSM, SMCKP, & DYNAMIC PROGRAMMING

**Tanggal:** 4 Desember 2026  
**Implementasi:** `app/Services/PopularityCalculatorService.php`, `app/Services/PackageOptimizerService.php`

---

## 1. Weighted Sum Model (WSM)

Perhitungan WSM dipisahkan untuk layanan **Snack** (`service_type = 'snack'`) dan **Nasi Box** (`service_type = 'nasi_box'`) agar skala volume penjualan dan margin tidak tercampur.

### Tingkat 1 — Skor Popularitas ($P_i$)
$$P_i = 100 \times \left(\alpha \cdot \frac{Q_i}{Q_{\max}} + \beta \cdot \frac{F_i}{F_{\max}}\right), \quad \alpha + \beta = 1,\; \alpha, \beta \ge 0$$
- $Q_i$: Total unit terjual menu $i$ pada transaksi valid non-test.
- $F_i$: Jumlah transaksi unik (`COUNT(DISTINCT invoice_no)`) yang memuat menu $i$.
- Parameter awal (draft): $\alpha = 0.60, \beta = 0.40$ (dikelola melalui `wsm_weight_configurations`).
- Menu tanpa transaksi ditandai `data_status = 'no_transactions'` dengan `popularity_score = NULL`.

### Tingkat 2 — Keuntungan & Utilitas WSM ($U_i$)
$$\Pi_i = \text{Harga Jual}_i - \text{HPP}_i$$
$$R_{\text{laba}, i} = \begin{cases} \frac{\Pi_i - \Pi_{\min}}{\Pi_{\max} - \Pi_{\min}}, & \text{jika } \Pi_{\max} \neq \Pi_{\min} \\ 1.0 \text{ (jika } \Pi_i > 0\text{) atau } 0.0, & \text{jika } \Pi_{\max} = \Pi_{\min} \end{cases}$$
$$U_i = 100 \times \left(w_1 \cdot R_{\text{pop}, i} + w_2 \cdot R_{\text{laba}, i}\right), \quad w_1 + w_2 = 1,\; w_1, w_2 \ge 0$$
- Parameter awal (draft): $w_1 = 0.55, w_2 = 0.45$.
- Jika HPP tidak tersedia (`NULL`), menu ditandai `data_status = 'missing_hpp'` dan `utility_score = NULL` (tidak diasumsikan dengan persentase harga jual).
- Normalisasi Min-Max menangani keuntungan negatif ($\Pi_i < 0$) secara valid tanpa pembagian dengan nol.

---

## 2. Layanan 1: Smart Snack Optimizer (Bounded Quantity-Extended SMCKP + DP)

Karena satu jenis snack boleh dipilih lebih dari 1 pcs ($q_i \in \{0, 1, \dots, q_{\max, i}\}$), formulasi yang digunakan adalah **Bounded / Quantity-Extended SMCKP**:
$$\max \sum_{i=1}^{M} u_i \cdot q_i$$
Kendala:
1. $\sum_{i=1}^{M} c_i \cdot q_i \le B_{\text{paket}}$
2. $0 \le q_i \le q_{\max, i}$ (jika dikonfigurasi admin pada `snack_optimizer_configs.max_qty_per_item`)
3. $P_{\min} \le \sum_{i=1}^{M} q_i \le P_{\max}$ (jika `min_total_pcs` / `max_total_pcs` dikonfigurasi admin)
4. $\sum_{i=1}^{M} \mathbb{I}(q_i > 0) \ge V_{\min}$ (jika `min_unique_items` dikonfigurasi admin)

Diselesaikan secara eksak menggunakan Dynamic Programming multi-tahap dengan state `(cost, total_pcs, unique_count)` dan *backtracking*.

---

## 3. Layanan 2: Smart Nasi Box Optimizer (SMCKP Template Replace & Recalculate + DP)

- Anggaran maksimal per box: $B_{\text{per\_box}} = \lfloor B_{\text{total}} / \text{jumlah\_box} \rfloor$.
- Rumus harga penggantian komponen pada `PackageTemplate`:
  $$\text{Harga Baru per Box} = \text{Harga Dasar Template} + \sum_{k} \left(\text{Adj}_{\text{terpilih}, k} - \text{Adj}_{\text{bawaan}, k}\right)$$
- Kendala kelompok wajib: $\sum_{j \in C_k} x_{kj} = 1$; kelompok opsional: $\sum_{j \in C_k} x_{kj} \le 1$.
- Kendala anggaran: $\text{Harga Baru per Box} \le B_{\text{per\_box}}$ dan $\text{Harga Baru per Box} \times \text{jumlah\_box} \le B_{\text{total}}$.
- Seluruh hasil disimpan sebagai snapshot pada `optimization_runs`, `optimization_results`, dan `optimization_result_items`.
