<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('menu_categories')) {
            Schema::create('menu_categories', function (Blueprint $table) {
                $table->id();
                $table->foreignId('parent_id')->nullable()->constrained('menu_categories')->nullOnDelete();
                $table->string('name');
                $table->string('slug')->unique();
                $table->string('service_type', 30)->nullable()->index(); // 'makanan_utama' | 'snack'
                $table->text('description')->nullable();
                $table->integer('sort_order')->default(0);
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
            });
        }

        Schema::table('menus', function (Blueprint $table) {
            if (!Schema::hasColumn('menus', 'menu_category_id')) {
                $table->foreignId('menu_category_id')->nullable()->after('category')->constrained('menu_categories')->nullOnDelete();
            }
            if (!Schema::hasColumn('menus', 'is_active')) {
                $table->boolean('is_active')->default(true)->after('component_type')->index();
            }
            if (!Schema::hasColumn('menus', 'is_demo')) {
                $table->boolean('is_demo')->default(false)->after('is_active');
            }
            if (Schema::hasColumn('menus', 'hpp') && \Illuminate\Support\Facades\DB::getDriverName() === 'mysql') {
                $table->integer('hpp')->nullable()->default(null)->change();
            }
        });
    }

    public function down(): void
    {
        Schema::table('menus', function (Blueprint $table) {
            if (Schema::hasColumn('menus', 'menu_category_id')) {
                $table->dropConstrainedForeignId('menu_category_id');
            }
            foreach (['is_active', 'is_demo'] as $col) {
                if (Schema::hasColumn('menus', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::dropIfExists('menu_categories');
    }
};
