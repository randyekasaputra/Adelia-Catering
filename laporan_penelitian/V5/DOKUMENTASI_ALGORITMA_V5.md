# DOKUMENTASI ALGORITMA V5 — WSM, SMCKP, & DYNAMIC PROGRAMMING

**Implementasi Aktual:**
- `app/Services/PopularityCalculatorService.php`
- `app/Services/PackageOptimizerService.php`

---

## 1. Weighted Sum Model (WSM)

Dihitung terpisah per kelompok layanan (`snack`: 168 menu; `nasi_box`: 14 paket):

1. **Popularitas ($P_i \in [0, 1]$):**
   $$P_i = \alpha \cdot \frac{Q_i}{Q_{\max}} + \beta \cdot \frac{F_i}{F_{\max}}, \quad \alpha = 0{,}60,\; \beta = 0{,}40$$
   *(Skor 0–100 di `popularity_score` = $100 \times P_i$).*
2. **Keuntungan Kotor ($\Pi_i$) & Normalisasi Min-Max ($K_i \in [0, 1]$):**
   $$\Pi_i = \text{Harga Jual}_i - \text{HPP}_i$$
   $$K_i = \begin{cases} \dfrac{\Pi_i - \Pi_{\min}}{\Pi_{\max} - \Pi_{\min}}, & \Pi_{\max} \neq \Pi_{\min} \\ 1{,}0 \text{ (jika } \Pi_i > 0\text{) atau } 0{,}0, & \Pi_{\max} = \Pi_{\min} \end{cases}$$
3. **Utilitas WSM ($U_i \in [0, 100]$):**
   $$U_i = 100 \times \left(w_{\text{pop}} \cdot P_i + w_{\text{profit}} \cdot K_i\right), \quad w_{\text{pop}} = 0{,}55,\; w_{\text{profit}} = 0{,}45$$
   - Menu tanpa transaksi (`no_transactions`, 5 menu) dan menu tanpa HPP (`missing_hpp`) bernilai `NULL` dan dikeluarkan dari kandidat optimasi.

---

## 2. Formulasi Matematis SMCKP Standar (`solveSmckpGroups` & `optimize`)

Diberikan $G$ kelompok kategori $C_1, C_2, \dots, C_G$ (terbagi atas kelompok wajib $G_{\text{req}}$ dan opsional $G_{\text{opt}}$) serta batas anggaran $B \in \mathbb{Z}^+$:

- **Variabel Keputusan:** $x_{ij} \in \{0, 1\}$ ($1$ jika alternatif $j \in C_i$ dipilih, $0$ jika tidak).
- **Fungsi Tujuan:**
  $$\max Z = \sum_{i=1}^{G} \sum_{j \in C_i} U_{ij} \cdot x_{ij}$$
- **Kendala:**
  1. Anggaran: $\sum_{i=1}^{G} \sum_{j \in C_i} p_{ij} \cdot x_{ij} \le B$
  2. Kelompok wajib: $\sum_{j \in C_i} x_{ij} = 1, \quad \forall i \in G_{\text{req}}$
  3. Kelompok opsional (selalu boleh dilewati pada semua $B$): $\sum_{j \in C_i} x_{ij} \le 1, \quad \forall i \in G_{\text{opt}}$
  4. Non-empty food: minimal 1 item makanan non-kemasan terpilih ($\text{has\_food} = 1$).

---

## 3. Persamaan Transisi Dynamic Programming & Backtracking

- **State:** $DP[i][b, f]$ menyimpan utilitas maksimum hingga tahap $i$ dengan total biaya eksak $b \in \{0, \dots, B\}$ (satuan integer Rp 1, tanpa pembulatan/scaling) dan indikator makanan $f \in \{0, 1\}$.
- **Base Case:** $DP[0][0, 0] = 0$, lainnya $-\infty$.
- **Recurrence Relation:**
  - Jika $i \in G_{\text{opt}}$ (transisi skip):
    $$DP[i][b, f] = \max\left(DP[i][b, f],\; DP[i-1][b, f]\right)$$
  - Untuk setiap $j \in C_i$ dengan $b + p_{ij} \le B$:
    $$f' = f \lor \mathbb{I}(j \notin \text{Kemasan})$$
    $$DP[i][b + p_{ij}, f'] = \max\left(DP[i][b + p_{ij}, f'],\; DP[i-1][b, f] + U_{ij}\right)$$
- **Tie-Breaking & Backtracking:** Pada tahap akhir $i = G$ dengan $f = 1$, pilih $(b^*, 1)$ dengan $U$ maksimum; jika selisih $\le 10^{-9}$, pilih $b$ terkecil. Rekonstruksi solusi dilakukan mundur dari $i = G$ ke $1$ menggunakan pointer `prev_key`.

---

## 4. Pseudocode `solveSmckpGroups()`

```text
INPUT: groups[1..G], budget B, requireNonEmptyFood
dp[0]["0|0"] = {cost: 0, has_food: 0, utility: 0.0, item: NULL, prev_key: NULL}
FOR i = 1 TO G:
    dp[i] = {}
    IF NOT groups[i].is_required:
        FOR EACH (key, state) IN dp[i-1]:
            dp[i][key] = max_util(dp[i][key], {cost: state.cost, has_food: state.has_food, utility: state.utility, item: NULL, prev_key: key})
    FOR EACH (key, state) IN dp[i-1]:
        FOR EACH item IN groups[i].items:
            newCost = state.cost + item.price
            IF newCost <= B:
                newFood = (state.has_food OR NOT item.is_packaging) ? 1 : 0
                newUtil = state.utility + (item.is_packaging ? 0.0 : item.utility_score)
                newKey  = newCost + "|" + (requireNonEmptyFood ? newFood : 0)
                dp[i][newKey] = max_util(dp[i][newKey], {cost: newCost, has_food: newFood, utility: newUtil, item: item, prev_key: key})
Pilih bestKey di dp[G] (has_food==1 jika requireNonEmptyFood) dengan utility max (tie-break: cost min).
Backtrack dari i = G ke 1 via prev_key.
```

---

## 5. Flowchart & Sequence Diagram

```mermaid
flowchart TD
    A[Start: groups, B] --> B["dp[0]['0|0'] = 0"]
    B --> C[Loop tahap i = 1..G]
    C --> D{Grup opsional?}
    D -- Ya --> E["Salin state dp[i-1] ke dp[i] (skip)"]
    D -- Tidak --> F[Skip tidak tersedia]
    E --> G[Loop state di dp i-1 dan item j di C_i]
    F --> G
    G --> H{"newCost = b + p_ij <= B?"}
    H -- Ya --> I["Update dp[i][newCost|newFood] jika util lebih tinggi"]
    H -- Tidak --> G
    I --> J{Tahap < G?}
    J -- Ya --> C
    J -- Tidak --> K["Pilih bestKey (has_food=1, util max, cost min)"]
    K --> L[Backtracking i = G..1]
    L --> M[Return Paket Optimal]
```

```mermaid
sequenceDiagram
    participant Test as Caller / Test / Controller
    participant Opt as PackageOptimizerService
    participant DB as MySQL research_v4
    Test->>DB: Ambil 163 Snack Valid WSM + 7 Kemasan
    Test->>Opt: solveSmckpGroups(groups, budget, true)
    Opt->>Opt: Evaluasi DP tahap 1..G (integer Rp 1)
    Opt->>Opt: Tie-breaking & Backtracking
    Opt-->>Test: Paket terpilih, total_price, total_utility, dp_states_evaluated
```

---

## 6. Kompleksitas & Variasi Optimizer

- **Kompleksitas Waktu:** $O\left(\sum_{i=1}^{G} |DP[i-1]| \cdot |C_i|\right) \le O(N \cdot B \cdot 2)$ pada implementasi sparse integer Rupiah (faktor $2$ berasal dari flag biner `has_food`), di mana $N = \sum |C_i|$ dan $B$ adalah anggaran dalam Rupiah.
- **Kompleksitas Ruang:** $O\left(\sum_{i=0}^{G} |DP[i]|\right) \le O(G \cdot B)$.
- **Variasi Optimizer di `PackageOptimizerService`:**
  1. `solveSmckpGroups()` & `optimize()`: **SMCKP Standar** ($x_{ij} \in \{0,1\}$, kategori opsional selalu boleh dilewati).
  2. `optimizeSnack()`: **Bounded Quantity-Extended SMCKP** (mengizinkan $q_i \ge 0$ berulang dengan state `(cost, pcs, unique)` — bukan SMCKP standar).
  3. `optimizeNasiBox()`: **Template Replace & Recalculate SMCKP** (membutuhkan `package_templates` & `price_adjustment`).
