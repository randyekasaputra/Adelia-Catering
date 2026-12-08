<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('wsm_weight_configurations')) {
            Schema::create('wsm_weight_configurations', function (Blueprint $table) {
                $table->id();
                $table->string('version_code', 50)->unique();
                $table->string('name');
                $table->string('service_type', 30)->index(); // snack | nasi_box
                $table->double('alpha_volume', 6, 4);
                $table->double('beta_frequency', 6, 4);
                $table->double('w1_popularity', 6, 4);
                $table->double('w2_profit', 6, 4);
                $table->string('status', 20)->default('draft')->index(); // draft | active | archived
                $table->boolean('is_final_research')->default(false);
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('wsm_calculation_results')) {
            Schema::create('wsm_calculation_results', function (Blueprint $table) {
                $table->id();
                $table->foreignId('wsm_weight_configuration_id')->constrained('wsm_weight_configurations')->cascadeOnDelete();
                $table->foreignId('menu_id')->constrained('menus')->cascadeOnDelete();
                $table->string('service_type', 30)->index();
                $table->date('period_start')->nullable();
                $table->date('period_end')->nullable();
                $table->bigInteger('total_qty_sold')->default(0);
                $table->integer('total_transactions')->default(0);
                $table->integer('selling_price')->default(0);
                $table->integer('hpp_used')->nullable();
                $table->integer('profit_per_unit')->nullable();
                $table->double('norm_popularity', 8, 4)->nullable();
                $table->double('norm_profit', 8, 4)->nullable();
                $table->double('popularity_score', 8, 2)->nullable();
                $table->double('utility_score', 8, 2)->nullable();
                $table->string('data_status', 40)->default('incomplete')->index(); // valid | no_transactions | missing_hpp | incomplete
                $table->timestamp('calculated_at')->useCurrent();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('wsm_calculation_results');
        Schema::dropIfExists('wsm_weight_configurations');
    }
};
