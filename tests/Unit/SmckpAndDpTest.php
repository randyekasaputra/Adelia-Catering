<?php

namespace Tests\Unit;

use App\Models\ComponentGroup;
use App\Models\ComponentOption;
use App\Models\Menu;
use App\Models\PackageTemplate;
use App\Models\PackageTemplateItem;
use App\Models\SnackOptimizerConfig;
use App\Services\PackageOptimizerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SmckpAndDpTest extends TestCase
{
    use RefreshDatabase;

    public function test_dp_matches_brute_force_enumeration_on_small_dataset(): void
    {
        $karbo1 = Menu::create(['name' => 'TEST Nasi Putih', 'price' => 4000, 'hpp' => 2500, 'category' => 'makanan', 'component_type' => 'karbohidrat', 'utility_score' => 80, 'is_active' => true]);
        $karbo2 = Menu::create(['name' => 'TEST Nasi Kuning', 'price' => 6000, 'hpp' => 3500, 'category' => 'makanan', 'component_type' => 'karbohidrat', 'utility_score' => 92, 'is_active' => true]);
        $lauk1  = Menu::create(['name' => 'TEST Ayam Goreng', 'price' => 10000, 'hpp' => 6500, 'category' => 'makanan', 'component_type' => 'lauk_utama', 'utility_score' => 88, 'is_active' => true]);
        $lauk2  = Menu::create(['name' => 'TEST Rendang', 'price' => 15000, 'hpp' => 9500, 'category' => 'makanan', 'component_type' => 'lauk_utama', 'utility_score' => 96, 'is_active' => true]);
        $sayur1 = Menu::create(['name' => 'TEST Capcay', 'price' => 5000, 'hpp' => 3000, 'category' => 'makanan', 'component_type' => 'sayur', 'utility_score' => 75, 'is_active' => true]);
        $pend1  = Menu::create(['name' => 'TEST Perkedel', 'price' => 3500, 'hpp' => 2000, 'category' => 'makanan', 'component_type' => 'lauk_pendamping', 'utility_score' => 70, 'is_active' => true]);
        $snack1 = Menu::create(['name' => 'TEST Risoles', 'price' => 3000, 'hpp' => 1800, 'category' => 'snack', 'component_type' => 'snack', 'utility_score' => 72, 'is_active' => true]);

        $budget = 25000;
        $svc = new PackageOptimizerService();
        $dpRes = $svc->optimize($budget, 'all', ['karbohidrat', 'lauk_utama', 'lauk_pendamping', 'sayur', 'snack']);

        $groups = [
            ['is_required' => true,  'items' => [['price' => 4000, 'utility_score' => 80], ['price' => 6000, 'utility_score' => 92]]],
            ['is_required' => true,  'items' => [['price' => 10000, 'utility_score' => 88], ['price' => 15000, 'utility_score' => 96]]],
            ['is_required' => false, 'items' => [['price' => 3500, 'utility_score' => 70]]],
            ['is_required' => false, 'items' => [['price' => 5000, 'utility_score' => 75]]],
            ['is_required' => false, 'items' => [['price' => 3000, 'utility_score' => 72]]],
        ];
        $bfRes = $svc->solveSmckpBruteForce($groups, $budget);

        $this->assertTrue($dpRes['success']);
        $this->assertNotNull($bfRes);
        $this->assertEqualsWithDelta($bfRes['utility'], $dpRes['total_utility'], 0.01);
        $this->assertSame($bfRes['cost'], $dpRes['total_price']);
        $this->assertLessThanOrEqual($budget, $dpRes['total_price']);
    }

    public function test_smart_snack_optimizer_allows_repeated_quantities_within_20k_budget(): void
    {
        Menu::create(['name' => 'TEST Donat Coklat', 'price' => 4000, 'hpp' => 2500, 'category' => 'snack', 'component_type' => 'snack', 'utility_score' => 90, 'is_active' => true]);
        Menu::create(['name' => 'TEST Risoles Mayo', 'price' => 4000, 'hpp' => 2400, 'category' => 'snack', 'component_type' => 'snack', 'utility_score' => 88, 'is_active' => true]);
        Menu::create(['name' => 'TEST Lemper Ayam', 'price' => 3000, 'hpp' => 1800, 'category' => 'snack', 'component_type' => 'snack', 'utility_score' => 60, 'is_active' => true]);
        Menu::create(['name' => 'TEST Snack Nonaktif', 'price' => 1000, 'hpp' => 500, 'category' => 'snack', 'component_type' => 'snack', 'utility_score' => 99, 'is_active' => false]);

        $config = SnackOptimizerConfig::create([
            'name'             => 'TEST Config',
            'min_total_pcs'    => 4,
            'max_total_pcs'    => 6,
            'max_qty_per_item' => 2,
            'min_unique_items' => 2,
            'is_active'        => true,
        ]);

        $svc = new PackageOptimizerService();
        $res = $svc->optimizeSnack(20000, 5, $config, false, true);

        $this->assertTrue($res['success']);
        $this->assertLessThanOrEqual(20000, $res['total_price']);
        $this->assertGreaterThanOrEqual(4, $res['total_pcs']);
        $this->assertLessThanOrEqual(6, $res['total_pcs']);
        $this->assertGreaterThanOrEqual(2, $res['unique_items_count']);
        $this->assertSame($res['total_price'] * 5, $res['total_event_price']);

        foreach ($res['snack_box_items'] as $item) {
            $this->assertNotSame('TEST Snack Nonaktif', $item['name']);
            $this->assertLessThanOrEqual(2, $item['qty']);
        }
    }

    public function test_smart_nasi_box_optimizer_5_million_for_100_boxes_replace_and_recalculate(): void
    {
        $nasiPutih = Menu::create(['name' => 'TEST Nasi Putih', 'price' => 5000, 'hpp' => 3000, 'category' => 'makanan', 'component_type' => 'karbohidrat', 'utility_score' => 80, 'is_active' => true]);
        $ayamBakar = Menu::create(['name' => 'TEST Ayam Bakar', 'price' => 15000, 'hpp' => 10000, 'category' => 'makanan', 'component_type' => 'lauk_utama', 'utility_score' => 85, 'is_active' => true]);
        $rendang   = Menu::create(['name' => 'TEST Rendang Sapi', 'price' => 22000, 'hpp' => 14000, 'category' => 'makanan', 'component_type' => 'lauk_utama', 'utility_score' => 98, 'is_active' => true]);

        $grpKarbo = ComponentGroup::create(['name' => 'Karbohidrat', 'code' => 'karbo', 'service_type' => 'nasi_box', 'is_required' => true]);
        $grpLauk  = ComponentGroup::create(['name' => 'Lauk Utama', 'code' => 'lauk', 'service_type' => 'nasi_box', 'is_required' => true]);

        ComponentOption::create(['component_group_id' => $grpKarbo->id, 'menu_id' => $nasiPutih->id, 'price_adjustment' => 0, 'is_active' => true]);
        ComponentOption::create(['component_group_id' => $grpLauk->id, 'menu_id' => $ayamBakar->id, 'price_adjustment' => 0, 'is_active' => true]);
        ComponentOption::create(['component_group_id' => $grpLauk->id, 'menu_id' => $rendang->id, 'price_adjustment' => 7000, 'is_active' => true]);

        $template = PackageTemplate::create([
            'name'         => 'TEST Nasi Box Reguler',
            'slug'         => 'test-nasi-box-reguler',
            'service_type' => 'nasi_box',
            'base_price'   => 40000,
            'is_active'    => true,
        ]);

        PackageTemplateItem::create(['package_template_id' => $template->id, 'component_group_id' => $grpKarbo->id, 'default_menu_id' => $nasiPutih->id, 'is_required' => true, 'allow_replace' => true, 'sort_order' => 1]);
        PackageTemplateItem::create(['package_template_id' => $template->id, 'component_group_id' => $grpLauk->id, 'default_menu_id' => $ayamBakar->id, 'is_required' => true, 'allow_replace' => true, 'sort_order' => 2]);

        $svc = new PackageOptimizerService();
        $res = $svc->optimizeNasiBox(5000000, 100, $template->id, true, true);

        $this->assertTrue($res['success']);
        $this->assertSame(50000, $res['budget']); // 5.000.000 / 100
        $this->assertSame(100, $res['portions']);
        $this->assertSame(47000, $res['total_price']); // 40.000 + (7.000 - 0)
        $this->assertSame(4700000, $res['total_event_price']);
        $this->assertLessThanOrEqual(5000000, $res['total_event_price']);
        $this->assertDatabaseHas('optimization_runs', ['service_type' => 'nasi_box', 'budget_per_unit' => 50000, 'portions' => 100, 'is_test' => true]);
    }

    public function test_optional_category_can_be_skipped_even_when_budget_allows_full_package(): void
    {
        // Fixture: A wajib (A1: 1000/1, A2: 5000/10), B opsional (B1: 1000/1), Budget: 5000 (>= minFullBudget 2000)
        $svc = new PackageOptimizerService();
        $groups = [
            ['code' => 'A', 'name' => 'Wajib A', 'is_required' => true, 'items' => [
                ['id' => 1, 'name' => 'A1', 'price' => 1000, 'utility_score' => 1.0],
                ['id' => 2, 'name' => 'A2', 'price' => 5000, 'utility_score' => 10.0],
            ]],
            ['code' => 'B', 'name' => 'Opsional B', 'is_required' => false, 'items' => [
                ['id' => 3, 'name' => 'B1', 'price' => 1000, 'utility_score' => 1.0],
            ]],
        ];

        $dp = $svc->solveSmckpGroups($groups, 5000, true);
        $bf = $svc->solveSmckpBruteForce($groups, 5000, true);

        $this->assertTrue($dp['success']);
        $this->assertSame(5000, $dp['total_price']);
        $this->assertEqualsWithDelta(10.0, $dp['total_utility'], 0.0001);
        $this->assertCount(1, $dp['selected_items']);
        $this->assertSame('A2', $dp['selected_items'][0]['name']);
        $this->assertSame(['B'], $dp['skipped_groups']);
        $this->assertEqualsWithDelta($bf['utility'], $dp['total_utility'], 0.0001);

        // Uji juga pada optimize() 5-kategori (karbohidrat wajib, sayur opsional)
        Menu::create(['name' => 'TEST A1', 'price' => 1000, 'hpp' => 500, 'category' => 'makanan', 'component_type' => 'karbohidrat', 'utility_score' => 1, 'is_active' => true]);
        Menu::create(['name' => 'TEST A2', 'price' => 5000, 'hpp' => 2000, 'category' => 'makanan', 'component_type' => 'karbohidrat', 'utility_score' => 10, 'is_active' => true]);
        Menu::create(['name' => 'TEST B1', 'price' => 1000, 'hpp' => 500, 'category' => 'makanan', 'component_type' => 'sayur', 'utility_score' => 1, 'is_active' => true]);

        $optRes = $svc->optimize(5000, 'all', ['karbohidrat', 'sayur']);
        $this->assertTrue($optRes['success']);
        $this->assertSame('TEST A2', $optRes['items']['karbohidrat']['name']);
        $this->assertTrue($optRes['items']['sayur']['is_skipped']);
        $this->assertEqualsWithDelta(10.0, $optRes['total_utility'], 0.01);
    }

    public function test_packaging_only_solution_is_rejected_and_dynamic_weights_override_cache(): void
    {
        $svc = new PackageOptimizerService();
        $groups = [
            ['code' => 'snack', 'name' => 'Snack', 'is_required' => false, 'items' => [
                ['id' => 1, 'name' => 'Roti', 'price' => 5000, 'utility_score' => 50.0],
            ]],
            ['code' => 'kemasan', 'name' => 'Kemasan', 'is_required' => false, 'is_packaging' => true, 'items' => [
                ['id' => 2, 'name' => 'Box 14x10', 'price' => 1000, 'utility_score' => 0.0, 'is_packaging' => true],
            ]],
        ];

        $onlyPack = $svc->solveSmckpGroups($groups, 2000, true);
        $this->assertFalse($onlyPack['success']);

        // Dynamic weights test
        Menu::create(['name' => 'TEST Karbo Pop', 'price' => 4000, 'hpp' => 3500, 'category' => 'makanan', 'component_type' => 'karbohidrat', 'popularity_score' => 90, 'utility_score' => 99, 'is_active' => true]);
        Menu::create(['name' => 'TEST Lauk Profit', 'price' => 10000, 'hpp' => 4000, 'category' => 'makanan', 'component_type' => 'lauk_utama', 'popularity_score' => 20, 'utility_score' => 99, 'is_active' => true]);

        $resPopOnly = $svc->optimize(20000, 'all', ['karbohidrat', 'lauk_utama'], 1.0, 0.0);
        $this->assertTrue($resPopOnly['success']);
        // Dengan w_pop=1.0, w_profit=0.0, utilitas karbohidrat = 90, lauk_utama = 20 -> total 110 (bukan 198 dari cache)
        $this->assertEqualsWithDelta(110.0, $resPopOnly['total_utility'], 0.01);
    }
}
