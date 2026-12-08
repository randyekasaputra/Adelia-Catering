<?php

namespace App\Http\Controllers;

use App\Models\CateringPackage;
use App\Models\PackageTemplate;
use App\Services\PackageOptimizerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class PackageController extends Controller
{
    protected PackageOptimizerService $optimizer;

    public function __construct(PackageOptimizerService $optimizer)
    {
        $this->optimizer = $optimizer;
    }

    /**
     * Tampilan Halaman Katalog Paket Katering & Smart Optimizer (Snack + Nasi Box)
     */
    public function index()
    {
        $packages = CateringPackage::with(['items.menu'])
            ->where('is_recommended', true)
            ->orderBy('price', 'asc')
            ->get();

        $templates = Schema::hasTable('package_templates')
            ? PackageTemplate::where('is_active', true)->orderBy('base_price')->get()
            : collect();

        return view('packages.index', compact('packages', 'templates'));
    }

    /**
     * Detail Tampilan Paket
     */
    public function detail($slug)
    {
        $package = CateringPackage::with(['items.menu'])
            ->where('slug', $slug)
            ->firstOrFail();

        $relatedPackages = CateringPackage::where('id', '!=', $package->id)
            ->take(3)
            ->get();

        return view('packages.detail', compact('package', 'relatedPackages'));
    }

    /**
     * API Layanan 1: Smart Snack Optimizer (SMCKP Standar atau Bounded Quantity-Extended SMCKP)
     */
    public function optimizeSnack(Request $request)
    {
        $request->validate([
            'budget'   => 'required|integer|min:1000|max:500000',
            'portions' => 'nullable|integer|min:1|max:5000',
            'mode'     => 'nullable|string|in:smckp_standard,bounded_qty',
        ]);

        $budget = (int) $request->input('budget');
        $portions = (int) $request->input('portions', 1);
        $mode = $request->input('mode', 'smckp_standard');

        $result = ($mode === 'bounded_qty')
            ? $this->optimizer->optimizeSnack($budget, $portions, null, true, false)
            : $this->optimizer->optimizeSnackSmckpStandard($budget, $portions, true, false);

        return response()->json($result, !empty($result['success']) ? 200 : 422);
    }

    /**
     * API Layanan 2: Smart Nasi Box Optimizer (Template Replace & Recalculate + SMCKP + DP)
     */
    public function optimizeNasiBox(Request $request)
    {
        $request->validate([
            'total_budget' => 'required|integer|min:5000|max:500000000',
            'portions'     => 'required|integer|min:1|max:5000',
            'template_id'  => 'nullable|integer|exists:package_templates,id',
        ]);

        $totalBudget = (int) $request->input('total_budget');
        $portions    = (int) $request->input('portions');
        $templateId  = $request->input('template_id') ? (int) $request->input('template_id') : null;

        $result = $this->optimizer->optimizeNasiBox($totalBudget, $portions, $templateId, true, false);

        return response()->json($result, !empty($result['success']) ? 200 : 422);
    }

    /**
     * API Kompatibilitas: Menjalankan Optimasi SMCKP + DP (Per Box atau Total Anggaran)
     */
    public function optimize(Request $request)
    {
        $request->validate([
            'budget'       => 'required_without:total_budget|nullable|numeric|min:5000|max:100000',
            'total_budget' => 'nullable|numeric|min:5000|max:500000000',
            'portions'     => 'nullable|integer|min:1|max:5000',
            'preference'   => 'nullable|string|in:all,ayam,daging,ikan',
            'categories'   => 'nullable|array',
            'categories.*' => 'string|in:karbohidrat,lauk_utama,lauk_pendamping,sayur,snack',
            'w_popularity' => 'nullable|numeric|min:0|max:1',
            'w_profit'     => 'nullable|numeric|min:0|max:1',
        ]);

        $isTotalBudgetMode = $request->filled('total_budget');
        $portions = $isTotalBudgetMode ? max(1, (int) $request->input('portions', 1)) : 1;

        if ($isTotalBudgetMode) {
            $totalBudget = (int) $request->input('total_budget');
            $budget = (int) floor($totalBudget / $portions);

            if ($budget < 5000 || $budget > 100000) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anggaran per box saat ini Rp ' . number_format($budget, 0, ',', '.') . ' (' . $portions . ' box dari Rp ' . number_format($totalBudget, 0, ',', '.') . '). Batas anggaran per box adalah Rp 5.000 s/d Rp 100.000.',
                ], 422);
            }
        } else {
            $budget = (int) $request->input('budget', 25000);
            $totalBudget = $budget;
        }

        $preference  = $request->input('preference', 'all');
        $categories  = $request->input('categories', null);
        $wPopularity = (float) $request->input('w_popularity', 0.55);
        $wProfit     = (float) $request->input('w_profit', 0.45);

        $result = $this->optimizer->optimize($budget, $preference, $categories, $wPopularity, $wProfit);

        if (!empty($result['success'])) {
            $totalEventPrice = (int) $result['total_price'] * $portions;
            $result['budget_mode'] = $isTotalBudgetMode ? 'total' : 'per_portion';
            $result['portions'] = $portions;
            $result['total_budget_input'] = $totalBudget;
            $result['total_event_price'] = $totalEventPrice;
            $result['total_event_remaining'] = max(0, $totalBudget - $totalEventPrice);
        }

        return response()->json($result);
    }
}
