<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('historical_import_batches')) {
            Schema::create('historical_import_batches', function (Blueprint $table) {
                $table->id();
                $table->string('batch_code', 60)->unique();
                $table->string('source_filename');
                $table->string('stored_path')->nullable();
                $table->string('mode', 20)->default('append'); // append | replace
                $table->string('status', 30)->default('uploaded')->index(); // uploaded | mapped | validated | committed | rolled_back | failed
                $table->integer('total_rows')->default(0);
                $table->integer('valid_rows')->default(0);
                $table->integer('duplicate_rows')->default(0);
                $table->integer('error_rows')->default(0);
                $table->json('column_mapping')->nullable();
                $table->string('backup_path')->nullable();
                $table->foreignId('imported_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('committed_at')->nullable();
                $table->timestamp('rolled_back_at')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('historical_transactions')) {
            Schema::create('historical_transactions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('import_batch_id')->nullable()->constrained('historical_import_batches')->nullOnDelete();
                $table->string('invoice_no', 100)->index();
                $table->date('transaction_date')->index();
                $table->string('customer_type', 50)->nullable();
                $table->string('status', 30)->default('completed')->index();
                $table->bigInteger('total_amount')->default(0);
                $table->boolean('is_test')->default(false)->index();
                $table->timestamps();

                $table->unique(['invoice_no', 'transaction_date'], 'hist_tx_invoice_date_unique');
            });
        }

        if (!Schema::hasTable('historical_transaction_details')) {
            Schema::create('historical_transaction_details', function (Blueprint $table) {
                $table->id();
                $table->foreignId('historical_transaction_id')->constrained('historical_transactions')->cascadeOnDelete();
                $table->foreignId('import_batch_id')->nullable()->constrained('historical_import_batches')->nullOnDelete();
                $table->foreignId('menu_id')->nullable()->constrained('menus')->nullOnDelete();
                $table->string('menu_name');
                $table->integer('qty')->default(1);
                $table->string('unit', 30)->default('pcs');
                $table->integer('unit_price')->default(0);
                $table->integer('discount')->default(0);
                $table->bigInteger('subtotal')->default(0);
                $table->integer('source_row_number')->nullable();
                $table->string('validation_status', 30)->default('valid'); // valid | duplicate | error
                $table->text('error_notes')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('historical_transaction_details');
        Schema::dropIfExists('historical_transactions');
        Schema::dropIfExists('historical_import_batches');
    }
};
