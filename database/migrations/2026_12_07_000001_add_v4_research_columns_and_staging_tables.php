<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('menus', function (Blueprint $table) {
            if (!Schema::hasColumn('menus', 'id_katalog')) {
                $table->string('id_katalog', 20)->nullable()->unique()->after('id');
            }
            if (!Schema::hasColumn('menus', 'nama_impor_unik')) {
                $table->string('nama_impor_unik')->nullable()->after('name');
            }
            if (!Schema::hasColumn('menus', 'layanan_wsm')) {
                $table->string('layanan_wsm', 30)->nullable()->index()->after('component_type');
            }
            if (!Schema::hasColumn('menus', 'satuan')) {
                $table->string('satuan', 100)->nullable()->after('layanan_wsm');
            }
            if (!Schema::hasColumn('menus', 'harga_max_rp')) {
                $table->integer('harga_max_rp')->nullable()->after('price');
            }
            if (!Schema::hasColumn('menus', 'halaman_pdf')) {
                $table->integer('halaman_pdf')->nullable()->after('satuan');
            }
            if (!Schema::hasColumn('menus', 'faktor_kapasitas')) {
                $table->double('faktor_kapasitas')->default(1)->after('halaman_pdf');
            }
            if (!Schema::hasColumn('menus', 'status_variant')) {
                $table->string('status_variant', 50)->nullable()->after('faktor_kapasitas');
            }
            if (!Schema::hasColumn('menus', 'provenance')) {
                $table->string('provenance', 50)->nullable()->after('status_variant');
            }
        });

        Schema::table('menu_hpp_histories', function (Blueprint $table) {
            if (!Schema::hasColumn('menu_hpp_histories', 'nonproduksi_estimasi_rp')) {
                $table->integer('nonproduksi_estimasi_rp')->nullable()->after('total_hpp');
            }
            if (!Schema::hasColumn('menu_hpp_histories', 'surplus_estimasi_rp')) {
                $table->integer('surplus_estimasi_rp')->nullable()->after('nonproduksi_estimasi_rp');
            }
            if (!Schema::hasColumn('menu_hpp_histories', 'provenance')) {
                $table->string('provenance', 50)->nullable()->index()->after('is_actual');
            }
        });

        Schema::table('historical_transactions', function (Blueprint $table) {
            if (!Schema::hasColumn('historical_transactions', 'status_data')) {
                $table->string('status_data', 30)->nullable()->index()->after('is_test');
            }
            if (!Schema::hasColumn('historical_transactions', 'tanggal_pesan')) {
                $table->date('tanggal_pesan')->nullable()->after('transaction_date');
            }
            if (!Schema::hasColumn('historical_transactions', 'tahun_acara')) {
                $table->integer('tahun_acara')->nullable()->after('tanggal_pesan');
            }
            if (!Schema::hasColumn('historical_transactions', 'jenis_pesanan')) {
                $table->string('jenis_pesanan', 50)->nullable()->after('tahun_acara');
            }
            if (!Schema::hasColumn('historical_transactions', 'kegiatan_simulasi')) {
                $table->string('kegiatan_simulasi', 100)->nullable()->after('jenis_pesanan');
            }
            if (!Schema::hasColumn('historical_transactions', 'periode_kalender')) {
                $table->string('periode_kalender', 50)->nullable()->after('kegiatan_simulasi');
            }
            if (!Schema::hasColumn('historical_transactions', 'unit_pesanan')) {
                $table->integer('unit_pesanan')->nullable()->after('periode_kalender');
            }
            if (!Schema::hasColumn('historical_transactions', 'beban_porsi_pcs')) {
                $table->integer('beban_porsi_pcs')->nullable()->after('unit_pesanan');
            }
            if (!Schema::hasColumn('historical_transactions', 'hpp_total_rp')) {
                $table->bigInteger('hpp_total_rp')->nullable()->after('total_amount');
            }
            if (!Schema::hasColumn('historical_transactions', 'nonproduksi_total_rp')) {
                $table->bigInteger('nonproduksi_total_rp')->nullable()->after('hpp_total_rp');
            }
            if (!Schema::hasColumn('historical_transactions', 'surplus_estimasi_rp')) {
                $table->bigInteger('surplus_estimasi_rp')->nullable()->after('nonproduksi_total_rp');
            }
            if (!Schema::hasColumn('historical_transactions', 'lead_time_hari')) {
                $table->integer('lead_time_hari')->nullable()->after('surplus_estimasi_rp');
            }
        });

        Schema::table('historical_transaction_details', function (Blueprint $table) {
            if (!Schema::hasColumn('historical_transaction_details', 'id_katalog')) {
                $table->string('id_katalog', 20)->nullable()->index()->after('menu_id');
            }
            if (!Schema::hasColumn('historical_transaction_details', 'nama_katalog')) {
                $table->string('nama_katalog')->nullable()->after('menu_name');
            }
            if (!Schema::hasColumn('historical_transaction_details', 'status_data')) {
                $table->string('status_data', 30)->nullable()->after('validation_status');
            }
            if (!Schema::hasColumn('historical_transaction_details', 'tanggal_pesan')) {
                $table->date('tanggal_pesan')->nullable()->after('status_data');
            }
            if (!Schema::hasColumn('historical_transaction_details', 'tanggal_acara')) {
                $table->date('tanggal_acara')->nullable()->after('tanggal_pesan');
            }
            if (!Schema::hasColumn('historical_transaction_details', 'kategori')) {
                $table->string('kategori', 50)->nullable()->after('tanggal_acara');
            }
            if (!Schema::hasColumn('historical_transaction_details', 'hpp_unit')) {
                $table->integer('hpp_unit')->nullable()->after('subtotal');
            }
            if (!Schema::hasColumn('historical_transaction_details', 'hpp_total')) {
                $table->bigInteger('hpp_total')->nullable()->after('hpp_unit');
            }
            if (!Schema::hasColumn('historical_transaction_details', 'nonproduksi_unit')) {
                $table->integer('nonproduksi_unit')->nullable()->after('hpp_total');
            }
            if (!Schema::hasColumn('historical_transaction_details', 'nonproduksi_total')) {
                $table->bigInteger('nonproduksi_total')->nullable()->after('nonproduksi_unit');
            }
            if (!Schema::hasColumn('historical_transaction_details', 'surplus_estimasi')) {
                $table->bigInteger('surplus_estimasi')->nullable()->after('nonproduksi_total');
            }
            if (!Schema::hasColumn('historical_transaction_details', 'faktor_kapasitas')) {
                $table->double('faktor_kapasitas')->nullable()->after('surplus_estimasi');
            }
            if (!Schema::hasColumn('historical_transaction_details', 'beban_porsi_pcs')) {
                $table->integer('beban_porsi_pcs')->nullable()->after('faktor_kapasitas');
            }
            $table->unique(['historical_transaction_id', 'id_katalog'], 'hist_det_tx_katalog_unique');
        });

        if (!Schema::hasTable('research_calendar_capacities')) {
            Schema::create('research_calendar_capacities', function (Blueprint $table) {
                $table->id();
                $table->date('tanggal')->unique();
                $table->string('hari', 20)->nullable();
                $table->string('hari_besar_terpilih')->nullable();
                $table->string('periode_simulasi', 50)->nullable();
                $table->double('bobot_permintaan')->default(1.0);
                $table->integer('jumlah_pesanan')->default(0);
                $table->integer('beban_porsi_pcs')->default(0);
                $table->integer('kapasitas_maks')->default(2500);
                $table->integer('sisa_kapasitas')->default(2500);
                $table->string('status', 20)->default('OK');
                $table->string('batch_code', 60)->nullable()->index();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('research_catalog_packages')) {
            Schema::create('research_catalog_packages', function (Blueprint $table) {
                $table->id();
                $table->string('id_katalog', 20)->unique();
                $table->string('nama_paket');
                $table->string('jenis', 50)->nullable();
                $table->integer('harga_dasar_min_rp')->default(0);
                $table->integer('harga_dasar_max_rp')->default(0);
                $table->string('satuan', 50)->nullable();
                $table->integer('halaman_pdf')->nullable();
                $table->text('komposisi_katalog')->nullable();
                $table->text('opsi_tambahan')->nullable();
                $table->string('sumber', 100)->nullable();
                $table->string('status_komponen', 60)->nullable();
                $table->string('status_harga_komponen', 60)->nullable();
                $table->string('batch_code', 60)->nullable()->index();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('research_catalog_packages');
        Schema::dropIfExists('research_calendar_capacities');

        Schema::table('historical_transaction_details', function (Blueprint $table) {
            $table->dropUnique('hist_det_tx_katalog_unique');
        });
    }
};
