<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('menu_price_histories')) {
            Schema::create('menu_price_histories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('menu_id')->constrained('menus')->cascadeOnDelete();
                $table->integer('price');
                $table->date('effective_from')->index();
                $table->date('effective_to')->nullable()->index();
                $table->string('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('menu_hpp_histories')) {
            Schema::create('menu_hpp_histories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('menu_id')->constrained('menus')->cascadeOnDelete();
                $table->integer('ingredient_cost')->default(0);
                $table->integer('packaging_cost')->default(0);
                $table->integer('direct_labor_cost')->default(0);
                $table->integer('overhead_cost')->default(0);
                $table->integer('total_hpp')->nullable();
                $table->date('effective_from')->index();
                $table->date('effective_to')->nullable()->index();
                $table->boolean('is_actual')->default(true);
                $table->string('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('menu_hpp_components')) {
            Schema::create('menu_hpp_components', function (Blueprint $table) {
                $table->id();
                $table->foreignId('menu_hpp_history_id')->constrained('menu_hpp_histories')->cascadeOnDelete();
                $table->string('ingredient_name');
                $table->double('usage_qty', 10, 3);
                $table->string('unit', 30);
                $table->integer('purchase_price');
                $table->integer('usage_cost');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_hpp_components');
        Schema::dropIfExists('menu_hpp_histories');
        Schema::dropIfExists('menu_price_histories');
    }
};
