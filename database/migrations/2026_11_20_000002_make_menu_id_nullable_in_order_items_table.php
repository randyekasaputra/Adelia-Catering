<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('order_items')) {
            return;
        }

        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        // Hapus foreign key constraint pada order_items.menu_id jika ada agar paket kustom (SMCKP / Snack Box) bisa disimpan dengan menu_id = NULL
        $fkRows = DB::select("
            SELECT CONSTRAINT_NAME
            FROM information_schema.KEY_COLUMN_USAGE
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = 'order_items'
              AND COLUMN_NAME = 'menu_id'
              AND REFERENCED_TABLE_NAME IS NOT NULL
        ");

        foreach ($fkRows as $row) {
            DB::statement("ALTER TABLE `order_items` DROP FOREIGN KEY `{$row->CONSTRAINT_NAME}`");
        }

        DB::statement("ALTER TABLE `order_items` MODIFY `menu_id` BIGINT UNSIGNED NULL");
    }

    public function down(): void
    {
        if (!Schema::hasTable('order_items')) {
            return;
        }

        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement("ALTER TABLE `order_items` MODIFY `menu_id` BIGINT UNSIGNED NOT NULL");
    }
};
