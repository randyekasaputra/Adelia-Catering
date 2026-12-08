<?php

namespace Tests\Unit;

use App\Models\HistoricalTransaction;
use App\Models\HistoricalTransactionDetail;
use App\Models\Menu;
use App\Models\WsmCalculationResult;
use App\Models\WsmWeightConfiguration;
use App\Services\PopularityCalculatorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WsmServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_weight_validation_rejects_negative_and_non_unit_sum(): void
    {
        $svc = new PopularityCalculatorService();

        $this->expectException(\InvalidArgumentException::class);
        $svc->validateWeights(-0.1, 1.1, 'WSM');
    }

    public function test_weight_validation_rejects_sum_not_equal_to_one(): void
    {
        $svc = new PopularityCalculatorService();

        $this->expectException(\InvalidArgumentException::class);
        $svc->validateWeights(0.6, 0.5, 'WSM');
    }

    public function test_wsm_empty_dataset_returns_false(): void
    {
        $svc = new PopularityCalculatorService();
        $res = $svc->calculateForService('snack');

        $this->assertFalse($res['success']);
        $this->assertSame(0, $res['processed_count']);
    }

    public function test_wsm_handles_missing_hpp_no_transactions_and_negative_profit(): void
    {
        $snackA = Menu::create([
            'name'           => 'TEST Snack Laba Tinggi',
            'price'          => 5000,
            'hpp'            => 3000, // profit +2000
            'category'       => 'snack',
            'component_type' => 'snack',
            'is_active'      => true,
        ]);
        $snackB = Menu::create([
            'name'           => 'TEST Snack Laba Negatif',
            'price'          => 4000,
            'hpp'            => 4500, // profit -500
            'category'       => 'snack',
            'component_type' => 'snack',
            'is_active'      => true,
        ]);
        $snackNoHpp = Menu::create([
            'name'           => 'TEST Snack Tanpa HPP',
            'price'          => 3000,
            'hpp'            => null,
            'category'       => 'snack',
            'component_type' => 'snack',
            'is_active'      => true,
        ]);
        $snackNoTx = Menu::create([
            'name'           => 'TEST Snack Tanpa Transaksi',
            'price'          => 3500,
            'hpp'            => 2000,
            'category'       => 'snack',
            'component_type' => 'snack',
            'is_active'      => true,
        ]);

        // Buat 2 transaksi unik
        $tx1 = HistoricalTransaction::create(['invoice_no' => 'TEST-INV-1', 'transaction_date' => '2025-01-10', 'status' => 'completed', 'is_test' => true]);
        $tx2 = HistoricalTransaction::create(['invoice_no' => 'TEST-INV-2', 'transaction_date' => '2025-01-11', 'status' => 'completed', 'is_test' => true]);

        HistoricalTransactionDetail::create(['historical_transaction_id' => $tx1->id, 'menu_id' => $snackA->id, 'menu_name' => $snackA->name, 'qty' => 100, 'unit_price' => 5000, 'subtotal' => 500000]);
        HistoricalTransactionDetail::create(['historical_transaction_id' => $tx2->id, 'menu_id' => $snackA->id, 'menu_name' => $snackA->name, 'qty' => 100, 'unit_price' => 5000, 'subtotal' => 500000]);
        HistoricalTransactionDetail::create(['historical_transaction_id' => $tx1->id, 'menu_id' => $snackB->id, 'menu_name' => $snackB->name, 'qty' => 100, 'unit_price' => 4000, 'subtotal' => 400000]);
        HistoricalTransactionDetail::create(['historical_transaction_id' => $tx1->id, 'menu_id' => $snackNoHpp->id, 'menu_name' => $snackNoHpp->name, 'qty' => 50, 'unit_price' => 3000, 'subtotal' => 150000]);

        $config = WsmWeightConfiguration::create([
            'version_code'   => 'TEST-WSM-1',
            'name'           => 'Test Config',
            'service_type'   => 'snack',
            'alpha_volume'   => 0.60,
            'beta_frequency' => 0.40,
            'w1_popularity'  => 0.55,
            'w2_profit'      => 0.45,
            'status'         => 'active',
        ]);

        $svc = new PopularityCalculatorService();
        $res = $svc->calculateForService('snack', $config, null, null, true);

        $this->assertTrue($res['success']);
        $this->assertSame(2, $res['valid_count']);
        $this->assertSame(2, $res['incomplete_count']);

        $resA = WsmCalculationResult::where('menu_id', $snackA->id)->first();
        $resB = WsmCalculationResult::where('menu_id', $snackB->id)->first();
        $resNoHpp = WsmCalculationResult::where('menu_id', $snackNoHpp->id)->first();
        $resNoTx = WsmCalculationResult::where('menu_id', $snackNoTx->id)->first();

        $this->assertSame('valid', $resA->data_status);
        $this->assertSame(100.0, $resA->utility_score); // Q_max, F_max, Profit_max -> 100

        $this->assertSame('valid', $resB->data_status);
        $this->assertSame(-500, $resB->profit_per_unit);
        $this->assertSame(0.0, $resB->norm_profit); // Min-max normalization maps min (-500) to 0.0

        $this->assertSame('missing_hpp', $resNoHpp->data_status);
        $this->assertNull($resNoHpp->utility_score);

        $this->assertSame('no_transactions', $resNoTx->data_status);
        $this->assertNull($resNoTx->utility_score);
    }
}
