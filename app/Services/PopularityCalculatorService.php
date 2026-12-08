<?php

namespace App\Services;

use App\Models\HistoricalSale;
use App\Models\HistoricalTransaction;
use App\Models\HistoricalTransactionDetail;
use App\Models\Menu;
use App\Models\MenuHppHistory;
use App\Models\MenuWeight;
use App\Models\WsmCalculationResult;
use App\Models\WsmWeightConfiguration;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class PopularityCalculatorService
{
    /**
     * Validasi bahwa pasangan bobot tidak negatif dan berjumlah tepat 1.0.
     */
    public function validateWeights(float $w1, float $w2, string $label = 'WSM'): void
    {
        if ($w1 < 0 || $w2 < 0) {
            throw new \InvalidArgumentException("Bobot {$label} tidak boleh bernilai negatif.");
        }
        if (abs(($w1 + $w2) - 1.0) > 0.0001) {
            throw new \InvalidArgumentException("Total bobot {$label} harus sama dengan 1.0 (saat ini: " . round($w1 + $w2, 4) . ").");
        }
    }

    /**
     * Hitung WSM terpisah per jenis layanan ('snack' atau 'nasi_box').
     * Menggunakan:
     * - Tingkat 1: P_i = 100 * [alpha * (Q_i / Q_max) + beta * (F_i / F_max)]
     * - Tingkat 2: U_i = w1 * R_popularitas + w2 * R_keuntungan (skala 0 - 100)
     *   dengan normalisasi Min-Max untuk keuntungan agar aman terhadap keuntungan negatif.
     */
    public function calculateForService(
        string $serviceType,
        ?WsmWeightConfiguration $config = null,
        ?string $periodStart = null,
        ?string $periodEnd = null,
        bool $includeTestTransactions = false,
        bool $researchMode = false,
        ?int $researchBatchId = null
    ): array {
        if (!in_array($serviceType, ['snack', 'nasi_box'], true)) {
            throw new \InvalidArgumentException("Tipe layanan WSM tidak valid: {$serviceType}");
        }

        if (!$config) {
            $config = WsmWeightConfiguration::where('service_type', $serviceType)
                ->whereIn('status', ['active', 'draft'])
                ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
                ->latest('id')
                ->first();

            if (!$config) {
                $config = WsmWeightConfiguration::create([
                    'version_code'      => 'DRAFT-' . strtoupper($serviceType) . '-' . now()->format('YmdHis'),
                    'name'              => 'Parameter Awal (Draft) - ' . ($serviceType === 'snack' ? 'Snack' : 'Nasi Box'),
                    'service_type'      => $serviceType,
                    'alpha_volume'      => 0.60,
                    'beta_frequency'    => 0.40,
                    'w1_popularity'     => 0.55,
                    'w2_profit'         => 0.45,
                    'status'            => 'draft',
                    'is_final_research' => false,
                ]);
            }
        }

        $alpha = (float) $config->alpha_volume;
        $beta  = (float) $config->beta_frequency;
        $w1    = (float) $config->w1_popularity;
        $w2    = (float) $config->w2_profit;

        $this->validateWeights($alpha, $beta, 'Popularitas (a + b)');
        $this->validateWeights($w1, $w2, 'WSM (w1 + w2)');

        // Ambil menu aktif sesuai layanan
        $menusQuery = Menu::query();
        if (Schema::hasColumn('menus', 'is_active')) {
            $menusQuery->where('is_active', true);
        }
        if ($researchMode && Schema::hasColumn('menus', 'layanan_wsm')) {
            $menusQuery->where('layanan_wsm', $serviceType);
        } elseif ($serviceType === 'snack') {
            $menusQuery->where('component_type', 'snack');
        } else {
            $menusQuery->where('component_type', '!=', 'snack');
        }
        $menus = $menusQuery->get();

        if ($menus->isEmpty()) {
            return [
                'success'         => false,
                'service_type'    => $serviceType,
                'message'         => "Belum ada menu aktif untuk layanan {$serviceType}.",
                'processed_count' => 0,
            ];
        }

        // Ambil statistik transaksi dari tabel ternormalisasi, atau fallback ke historical_sales jika detail kosong
        $salesStats = $this->fetchSalesStats($menus->pluck('id')->all(), $periodStart, $periodEnd, $includeTestTransactions, $researchMode, $researchBatchId);

        $maxQty = 0;
        $maxTrans = 0;
        foreach ($menus as $menu) {
            $stat = $salesStats[$menu->id] ?? null;
            if ($stat) {
                $maxQty = max($maxQty, (int) $stat['total_qty']);
                $maxTrans = max($maxTrans, (int) $stat['total_trans']);
            }
        }

        // Kumpulkan keuntungan aktual untuk normalisasi Min-Max (hanya menu dengan HPP aktual tersedia)
        $profits = [];
        $hppMap = [];
        foreach ($menus as $menu) {
            $hpp = $this->resolveHppForMenu($menu, $periodEnd, $researchMode);
            $hppMap[$menu->id] = $hpp;
            if ($hpp !== null) {
                $profits[$menu->id] = (int) $menu->price - $hpp;
            }
        }

        $minProfit = !empty($profits) ? min($profits) : null;
        $maxProfit = !empty($profits) ? max($profits) : null;

        $now = Carbon::now();
        $validCount = 0;
        $incompleteCount = 0;

        DB::beginTransaction();
        try {
            // Hapus hasil sebelumnya untuk konfigurasi yang sama agar tidak menumpuk duplikat per versi
            WsmCalculationResult::where('wsm_weight_configuration_id', $config->id)
                ->where('service_type', $serviceType)
                ->delete();

            foreach ($menus as $menu) {
                $stat = $salesStats[$menu->id] ?? null;
                $totalQty = $stat ? (int) $stat['total_qty'] : 0;
                $totalTrans = $stat ? (int) $stat['total_trans'] : 0;
                $totalRev = $stat ? (int) $stat['total_rev'] : 0;

                $hasTransactions = ($totalQty > 0 && $totalTrans > 0 && $maxQty > 0 && $maxTrans > 0);
                $hppUsed = $hppMap[$menu->id];
                $hasHpp = ($hppUsed !== null);

                // Tingkat 1: Popularitas
                $volumeScore = $hasTransactions ? round($totalQty / $maxQty, 4) : null;
                $freqScore   = $hasTransactions ? round($totalTrans / $maxTrans, 4) : null;
                $normPop     = $hasTransactions ? round(($alpha * $volumeScore) + ($beta * $freqScore), 4) : null;
                $popularityScore = $normPop !== null ? round($normPop * 100, 2) : null;

                // Tingkat 2: Keuntungan & Normalisasi Min-Max (menangani keuntungan negatif secara valid)
                $profitPerUnit = $hasHpp ? ((int) $menu->price - $hppUsed) : null;
                $normProfit = null;
                if ($profitPerUnit !== null && $minProfit !== null && $maxProfit !== null) {
                    if ($maxProfit === $minProfit) {
                        $normProfit = ($profitPerUnit > 0) ? 1.0 : 0.0;
                    } else {
                        $normProfit = round(($profitPerUnit - $minProfit) / ($maxProfit - $minProfit), 4);
                    }
                }

                // Tentukan status kelengkapan data
                if ($hasTransactions && $hasHpp) {
                    $dataStatus = 'valid';
                    $utilityScore = round((($w1 * $normPop) + ($w2 * $normProfit)) * 100, 2);
                    $validCount++;
                } elseif (!$hasTransactions && !$hasHpp) {
                    $dataStatus = 'incomplete';
                    $utilityScore = null;
                    $incompleteCount++;
                } elseif (!$hasTransactions) {
                    $dataStatus = 'no_transactions';
                    $utilityScore = null;
                    $incompleteCount++;
                } else {
                    $dataStatus = 'missing_hpp';
                    $utilityScore = null;
                    $incompleteCount++;
                }

                WsmCalculationResult::create([
                    'wsm_weight_configuration_id' => $config->id,
                    'menu_id'                     => $menu->id,
                    'service_type'                => $serviceType,
                    'period_start'                => $periodStart,
                    'period_end'                  => $periodEnd,
                    'total_qty_sold'              => $totalQty,
                    'total_transactions'          => $totalTrans,
                    'selling_price'               => (int) $menu->price,
                    'hpp_used'                    => $hppUsed,
                    'profit_per_unit'             => $profitPerUnit,
                    'norm_popularity'             => $normPop,
                    'norm_profit'                 => $normProfit,
                    'popularity_score'            => $popularityScore,
                    'utility_score'               => $utilityScore,
                    'data_status'                 => $dataStatus,
                    'calculated_at'               => $now,
                ]);

                // Sinkronkan cache pada menu_weights & menus hanya pada mode operasional (jangan timpa cache operasional saat mode penelitian)
                if (!$researchMode) {
                    MenuWeight::updateOrCreate(
                        ['menu_id' => $menu->id],
                        [
                            'total_qty_sold'     => $totalQty,
                            'total_transactions' => $totalTrans,
                            'total_revenue'      => $totalRev,
                            'volume_score'       => $volumeScore ?? 0,
                            'frequency_score'    => $freqScore ?? 0,
                            'popularity_score'   => $popularityScore ?? 0,
                            'hpp'                => $hppUsed ?? 0,
                            'profit_per_portion' => $profitPerUnit ?? 0,
                            'profit_score'       => $normProfit ?? 0,
                            'utility_score'      => $utilityScore ?? 0,
                            'last_calculated_at' => $now,
                        ]
                    );

                    Menu::where('id', $menu->id)->update([
                        'popularity_score' => $popularityScore ?? 0,
                        'utility_score'    => $utilityScore ?? 0,
                    ]);
                }
            }

            DB::commit();

            return [
                'success'          => true,
                'service_type'     => $serviceType,
                'configuration_id' => $config->id,
                'version_code'     => $config->version_code,
                'processed_count'  => $menus->count(),
                'valid_count'      => $validCount,
                'incomplete_count' => $incompleteCount,
                'message'          => "Perhitungan WSM ({$serviceType}) selesai: {$validCount} menu valid, {$incompleteCount} menu belum lengkap datanya.",
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            return [
                'success'         => false,
                'service_type'    => $serviceType,
                'message'         => 'Gagal menghitung WSM: ' . $e->getMessage(),
                'processed_count' => 0,
            ];
        }
    }

    /**
     * Wrapper untuk menghitung WSM kedua layanan sekaligus (Snack & Nasi Box).
     */
    public function calculateAll(float $wPopularity = 0.55, float $wProfit = 0.45, float $alphaVolume = 0.60, float $betaFrequency = 0.40): array
    {
        $this->validateWeights($alphaVolume, $betaFrequency, 'Popularitas (a + b)');
        $this->validateWeights($wPopularity, $wProfit, 'WSM (w1 + w2)');

        $results = [];
        $totalProcessed = 0;

        foreach (['snack', 'nasi_box'] as $svc) {
            $config = WsmWeightConfiguration::create([
                'version_code'      => 'WSM-' . strtoupper($svc) . '-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(3)),
                'name'              => 'Kalkulasi WSM ' . ($svc === 'snack' ? 'Snack' : 'Nasi Box'),
                'service_type'      => $svc,
                'alpha_volume'      => $alphaVolume,
                'beta_frequency'    => $betaFrequency,
                'w1_popularity'     => $wPopularity,
                'w2_profit'         => $wProfit,
                'status'            => 'active',
                'is_final_research' => false,
                'created_by'        => auth()->id(),
            ]);

            // Arsipkan versi aktif sebelumnya untuk service_type ini
            WsmWeightConfiguration::where('service_type', $svc)
                ->where('id', '!=', $config->id)
                ->where('status', 'active')
                ->update(['status' => 'archived']);

            $res = $this->calculateForService($svc, $config);
            $results[$svc] = $res;
            $totalProcessed += $res['processed_count'] ?? 0;
        }

        return [
            'success'         => true,
            'processed_count' => $totalProcessed,
            'details'         => $results,
            'message'         => "WSM berhasil dihitung terpisah untuk Snack dan Nasi Box ({$totalProcessed} menu dievaluasi).",
        ];
    }

    private function fetchSalesStats(array $menuIds, ?string $periodStart, ?string $periodEnd, bool $includeTest, bool $researchMode = false, ?int $researchBatchId = null): array
    {
        $stats = [];

        $hasNormalized = $researchMode || HistoricalTransactionDetail::whereIn('menu_id', $menuIds)->exists();
        if ($hasNormalized) {
            $rows = HistoricalTransactionDetail::join(
                    'historical_transactions',
                    'historical_transaction_details.historical_transaction_id',
                    '=',
                    'historical_transactions.id'
                )
                ->whereIn('historical_transaction_details.menu_id', $menuIds)
                ->where('historical_transaction_details.validation_status', 'valid')
                ->where('historical_transactions.status', '!=', 'cancelled')
                ->when($researchMode, function ($q) use ($researchBatchId) {
                    $q->where('historical_transactions.is_test', true)
                      ->where('historical_transactions.status_data', 'SINTETIS');
                    if ($researchBatchId !== null) {
                        $q->where('historical_transactions.import_batch_id', $researchBatchId);
                    }
                })
                ->when(!$researchMode && !$includeTest, fn($q) => $q->where('historical_transactions.is_test', false))
                ->when($periodStart, fn($q) => $q->whereDate('historical_transactions.transaction_date', '>=', $periodStart))
                ->when($periodEnd, fn($q) => $q->whereDate('historical_transactions.transaction_date', '<=', $periodEnd))
                ->select(
                    'historical_transaction_details.menu_id',
                    DB::raw('SUM(historical_transaction_details.qty) as total_qty'),
                    DB::raw('COUNT(DISTINCT historical_transactions.invoice_no) as total_trans'),
                    DB::raw('SUM(historical_transaction_details.subtotal) as total_rev')
                )
                ->groupBy('historical_transaction_details.menu_id')
                ->get();

            foreach ($rows as $r) {
                $stats[$r->menu_id] = [
                    'total_qty'   => (int) $r->total_qty,
                    'total_trans' => (int) $r->total_trans,
                    'total_rev'   => (int) $r->total_rev,
                ];
            }
            return $stats;
        }

        // Fallback baca dari historical_sales jika data lama sudah diimpor sebelumnya
        $legacyRows = HistoricalSale::whereIn('menu_id', $menuIds)
            ->when($periodStart, fn($q) => $q->whereDate('transaction_date', '>=', $periodStart))
            ->when($periodEnd, fn($q) => $q->whereDate('transaction_date', '<=', $periodEnd))
            ->select(
                'menu_id',
                DB::raw('SUM(qty) as total_qty'),
                DB::raw('COUNT(DISTINCT invoice_no) as total_trans'),
                DB::raw('SUM(total_price) as total_rev')
            )
            ->groupBy('menu_id')
            ->get();

        foreach ($legacyRows as $r) {
            $stats[$r->menu_id] = [
                'total_qty'   => (int) $r->total_qty,
                'total_trans' => (int) $r->total_trans,
                'total_rev'   => (int) $r->total_rev,
            ];
        }

        return $stats;
    }

    private function resolveHppForMenu(Menu $menu, ?string $asOfDate = null, bool $researchMode = false): ?int
    {
        if (Schema::hasTable('menu_hpp_histories')) {
            $hist = MenuHppHistory::where('menu_id', $menu->id)
                ->when($researchMode, function ($q) {
                    $q->where('is_actual', false)->where('provenance', 'ESTIMASI_SIMULASI');
                }, function ($q) {
                    $q->where('is_actual', true);
                })
                ->whereNotNull('total_hpp')
                ->when($asOfDate, function ($q) use ($asOfDate) {
                    $q->whereDate('effective_from', '<=', $asOfDate)
                      ->where(function ($sub) use ($asOfDate) {
                          $sub->whereNull('effective_to')->orWhereDate('effective_to', '>=', $asOfDate);
                      });
                })
                ->orderByDesc('effective_from')
                ->first();

            if ($hist && $hist->total_hpp !== null) {
                return (int) $hist->total_hpp;
            }
        }

        return $researchMode ? null : $menu->effective_hpp;
    }
}
