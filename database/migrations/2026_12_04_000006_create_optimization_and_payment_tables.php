<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('optimization_runs')) {
            Schema::create('optimization_runs', function (Blueprint $table) {
                $table->id();
                $table->string('run_code', 60)->unique();
                $table->string('service_type', 30)->index(); // snack | nasi_box
                $table->foreignId('package_template_id')->nullable()->constrained('package_templates')->nullOnDelete();
                $table->foreignId('wsm_weight_configuration_id')->nullable()->constrained('wsm_weight_configurations')->nullOnDelete();
                $table->bigInteger('total_budget');
                $table->integer('portions')->default(1);
                $table->integer('budget_per_unit');
                $table->json('parameters_json')->nullable();
                $table->integer('dp_states_evaluated')->default(0);
                $table->double('execution_time_ms', 10, 2)->default(0);
                $table->string('status', 20)->default('success')->index(); // success | infeasible | error
                $table->text('message')->nullable();
                $table->boolean('is_test')->default(false)->index();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('optimization_results')) {
            Schema::create('optimization_results', function (Blueprint $table) {
                $table->id();
                $table->foreignId('optimization_run_id')->constrained('optimization_runs')->cascadeOnDelete();
                $table->integer('total_price_per_unit');
                $table->bigInteger('total_price_all');
                $table->integer('remaining_budget_per_unit');
                $table->bigInteger('remaining_budget_all');
                $table->integer('total_hpp_per_unit')->nullable();
                $table->double('total_utility', 10, 2)->default(0);
                $table->double('average_utility', 8, 2)->default(0);
                $table->text('explanation_text')->nullable();
                $table->json('backtracking_trace_json')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('optimization_result_items')) {
            Schema::create('optimization_result_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('optimization_result_id')->constrained('optimization_results')->cascadeOnDelete();
                $table->foreignId('component_group_id')->nullable()->constrained('component_groups')->nullOnDelete();
                $table->foreignId('menu_id')->nullable()->constrained('menus')->nullOnDelete();
                $table->string('menu_name');
                $table->integer('qty_per_unit')->default(1);
                $table->integer('unit_price')->default(0);
                $table->integer('price_adjustment')->nullable();
                $table->double('utility_score', 8, 2)->nullable();
                $table->boolean('is_skipped')->default(false);
                $table->boolean('is_replaced')->default(false);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('payments')) {
            Schema::create('payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
                $table->string('midtrans_order_id', 100)->nullable()->index();
                $table->string('payment_type', 50)->nullable();
                $table->string('payment_scheme', 10);
                $table->integer('gross_amount');
                $table->string('status', 30)->default('pending')->index();
                $table->string('snap_token')->nullable();
                $table->json('payload_json')->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->timestamps();
            });
        }

        Schema::table('order_items', function (Blueprint $table) {
            if (!Schema::hasColumn('order_items', 'optimization_result_id')) {
                $table->foreignId('optimization_result_id')->nullable()->after('subtotal')->constrained('optimization_results')->nullOnDelete();
            }
            if (!Schema::hasColumn('order_items', 'snapshot_json')) {
                $table->json('snapshot_json')->nullable()->after('optimization_result_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            if (Schema::hasColumn('order_items', 'optimization_result_id')) {
                $table->dropConstrainedForeignId('optimization_result_id');
            }
            if (Schema::hasColumn('order_items', 'snapshot_json')) {
                $table->dropColumn('snapshot_json');
            }
        });

        Schema::dropIfExists('payments');
        Schema::dropIfExists('optimization_result_items');
        Schema::dropIfExists('optimization_results');
        Schema::dropIfExists('optimization_runs');
    }
};
