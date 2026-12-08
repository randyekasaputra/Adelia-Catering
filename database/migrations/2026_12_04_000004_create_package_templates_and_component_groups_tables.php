<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('package_templates')) {
            Schema::create('package_templates', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('slug')->unique();
                $table->string('service_type', 30)->default('nasi_box')->index(); // nasi_box | snack
                $table->text('description')->nullable();
                $table->integer('base_price')->default(0);
                $table->integer('base_hpp')->nullable();
                $table->string('image')->nullable();
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('component_groups')) {
            Schema::create('component_groups', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('code', 60)->unique();
                $table->string('service_type', 30)->default('nasi_box')->index();
                $table->boolean('is_required')->default(true);
                $table->integer('min_select')->default(1);
                $table->integer('max_select')->default(1);
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('component_options')) {
            Schema::create('component_options', function (Blueprint $table) {
                $table->id();
                $table->foreignId('component_group_id')->constrained('component_groups')->cascadeOnDelete();
                $table->foreignId('menu_id')->constrained('menus')->cascadeOnDelete();
                $table->integer('price_adjustment')->nullable();
                $table->integer('max_qty')->default(1);
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();

                $table->unique(['component_group_id', 'menu_id'], 'comp_opt_group_menu_unique');
            });
        }

        if (!Schema::hasTable('package_template_items')) {
            Schema::create('package_template_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('package_template_id')->constrained('package_templates')->cascadeOnDelete();
                $table->foreignId('component_group_id')->constrained('component_groups')->cascadeOnDelete();
                $table->foreignId('default_menu_id')->nullable()->constrained('menus')->nullOnDelete();
                $table->boolean('is_required')->default(true);
                $table->boolean('allow_replace')->default(true);
                $table->integer('sort_order')->default(0);
                $table->timestamps();

                $table->unique(['package_template_id', 'component_group_id'], 'pkg_tpl_group_unique');
            });
        }

        if (!Schema::hasTable('snack_optimizer_configs')) {
            Schema::create('snack_optimizer_configs', function (Blueprint $table) {
                $table->id();
                $table->string('name')->default('Konfigurasi Default');
                $table->integer('min_total_pcs')->nullable();
                $table->integer('max_total_pcs')->nullable();
                $table->integer('max_qty_per_item')->nullable();
                $table->integer('min_unique_items')->nullable();
                $table->json('category_rules_json')->nullable();
                $table->boolean('is_active')->default(true)->index();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('snack_optimizer_configs');
        Schema::dropIfExists('package_template_items');
        Schema::dropIfExists('component_options');
        Schema::dropIfExists('component_groups');
        Schema::dropIfExists('package_templates');
    }
};
