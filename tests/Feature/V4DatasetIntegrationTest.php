<?php

namespace Tests\Feature;

use App\Models\HistoricalTransaction;
use App\Models\HistoricalTransactionDetail;
use App\Models\Menu;
use App\Models\MenuHppHistory;
use App\Models\WsmCalculationResult;
use App\Models\WsmWeightConfiguration;
use App\Services\PopularityCalculatorService;
use App\Services\V4ResearchImporterService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class V4DatasetIntegrationTest extends TestCase
{
    use RefreshDatabase;

    private string $datasetDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->datasetDir = base_path('dataset/ADELIA_INTEGRASI_V4');
    }

    public function test_v4_dry_run_commit_idempotency_wsm_and_rollback(): void
    {
        $importer = new V4ResearchImporterService();

        // 1. Dry-run
        $dry = $importer->dryRun($this->datasetDir);
        $this->assertTrue($dry['ready_to_commit']);
        $this->assertSame(213, $dry['counts']['menus_input']);
        $this->assertSame(206, $dry['counts']['hpp_input']);
        $this->assertSame(1500, $dry['counts']['headers_input']);
        $this->assertSame(3198, $dry['counts']['details_input']);
        $this->assertSame(34, $dry['counts']['packages_input']);
        $this->assertSame(1096, $dry['counts']['calendar_input']);
        $this->assertSame(2200980000, $dry['totals']['omzet']);
        $this->assertSame(2003373750, $dry['totals']['hpp']);
        $this->assertSame(121365400, $dry['totals']['surplus_estimasi']);
        $this->assertSame(263775, $dry['totals']['total_beban']);
        $this->assertSame(2450, $dry['totals']['peak_daily_beban']);
        $this->assertSame(0, $dry['totals']['capacity_violations']);

        // 2. Commit #1
        $res1 = $importer->commit($this->datasetDir);
        $this->assertTrue($res1['success']);
        $this->assertSame(213, Menu::count());
        $this->assertSame(206, MenuHppHistory::where('is_actual', false)->where('provenance', 'ESTIMASI_SIMULASI')->count());
        $this->assertSame(1500, HistoricalTransaction::where('is_test', true)->where('status_data', 'SINTETIS')->count());
        $this->assertSame(3198, HistoricalTransactionDetail::where('status_data', 'SINTETIS')->count());
        $this->assertSame(1096, DB::table('research_calendar_capacities')->count());
        $this->assertSame(34, DB::table('research_catalog_packages')->count());

        // Pastikan 7 item tanpa HPP tidak memiliki HPP
        $this->assertSame(7, Menu::whereDoesntHave('hppHistories')->count());
        // Pastikan 3 pasangan ambigu berstatus BELUM_TERVALIDASI
        $this->assertSame(6, Menu::where('status_variant', 'BELUM_TERVALIDASI')->count());
        // Pastikan tidak ada orphan detail
        $this->assertSame(0, HistoricalTransactionDetail::whereNull('menu_id')->count());

        // 3. Commit #2 (Uji Idempotensi)
        $res2 = $importer->commit($this->datasetDir);
        $this->assertTrue($res2['success']);
        $this->assertSame(0, $res2['stats']['menus_inserted']);
        $this->assertSame(0, $res2['stats']['headers_inserted']);
        $this->assertSame(0, $res2['stats']['details_inserted']);
        $this->assertSame(1500, $res2['stats']['headers_skipped']);
        $this->assertSame(3198, $res2['stats']['details_skipped']);
        $this->assertSame(3198, HistoricalTransactionDetail::count());

        // 4. Rekalkulasi WSM Mode Penelitian (terisolasi dari operasional)
        $popSvc = new PopularityCalculatorService();
        $batchId = $res1['batch_id'];

        $cfgSnack = WsmWeightConfiguration::create([
            'version_code'   => 'V4-RES-SNACK',
            'name'           => 'WSM Penelitian V4 Snack',
            'service_type'   => 'snack',
            'alpha_volume'   => 0.60,
            'beta_frequency' => 0.40,
            'w1_popularity'  => 0.55,
            'w2_profit'      => 0.45,
            'status'         => 'draft',
        ]);
        $cfgNasi = WsmWeightConfiguration::create([
            'version_code'   => 'V4-RES-NASIBOX',
            'name'           => 'WSM Penelitian V4 Nasi Box',
            'service_type'   => 'nasi_box',
            'alpha_volume'   => 0.60,
            'beta_frequency' => 0.40,
            'w1_popularity'  => 0.55,
            'w2_profit'      => 0.45,
            'status'         => 'draft',
        ]);

        $wsmSnack = $popSvc->calculateForService('snack', $cfgSnack, '2023-01-01', '2025-12-31', true, true, $batchId);
        $wsmNasi  = $popSvc->calculateForService('nasi_box', $cfgNasi, '2023-01-01', '2025-12-31', true, true, $batchId);

        $this->assertTrue($wsmSnack['success']);
        $this->assertTrue($wsmNasi['success']);
        $this->assertSame(168, $wsmSnack['processed_count']);
        $this->assertSame(14, $wsmNasi['processed_count']);
        $this->assertSame(182, WsmCalculationResult::count());
        $this->assertSame(5, WsmCalculationResult::where('data_status', 'no_transactions')->whereNull('utility_score')->count());
        // Pastikan cache operasional menus.utility_score tidak tertimpa
        $this->assertSame(0, Menu::where('utility_score', '>', 0)->count());

        // 5. Uji Rollback
        $rb = $importer->rollback(V4ResearchImporterService::BATCH_CODE);
        $this->assertTrue($rb['success']);
        $this->assertSame(3198, $rb['deleted_details']);
        $this->assertSame(1500, $rb['deleted_headers']);
        $this->assertSame(0, HistoricalTransaction::count());
        $this->assertSame(0, HistoricalTransactionDetail::count());
        $this->assertSame(0, MenuHppHistory::count());
    }
}
