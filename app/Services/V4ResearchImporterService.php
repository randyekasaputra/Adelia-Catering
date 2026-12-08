<?php

namespace App\Services;

use App\Models\HistoricalImportBatch;
use App\Models\HistoricalTransaction;
use App\Models\HistoricalTransactionDetail;
use App\Models\Menu;
use App\Models\MenuCategory;
use App\Models\MenuHppHistory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class V4ResearchImporterService
{
    public const AMBIGUOUS_IDS = ['S072', 'S073', 'S083', 'S087', 'B04', 'B07'];
    public const BATCH_CODE = 'V4-RESEARCH-2023-2025';

    /**
     * Dry-run validasi seluruh file dataset V4 tanpa menulis ke database.
     */
    public function dryRun(string $datasetDir): array
    {
        $menus = $this->readCsvAssoc($datasetDir . DIRECTORY_SEPARATOR . '01_MAPPING_MENU.csv');
        $hpps = $this->readCsvAssoc($datasetDir . DIRECTORY_SEPARATOR . '02_HPP_ESTIMASI.csv');
        $headers = $this->readCsvAssoc($datasetDir . DIRECTORY_SEPARATOR . '03_HEADER_TRANSAKSI.csv');
        $details = $this->readCsvAssoc($datasetDir . DIRECTORY_SEPARATOR . '04_DETAIL_IMPOR.csv');
        $packages = $this->readCsvAssoc($datasetDir . DIRECTORY_SEPARATOR . '05_PAKET_KATALOG.csv');
        $calendar = $this->readCsvAssoc($datasetDir . DIRECTORY_SEPARATOR . '07_KALENDER_KAPASITAS.csv');

        $menuByKatalog = [];
        $ambiguousFound = [];
        $noHppItems = [];
        foreach ($menus as $row) {
            $idKat = $row['id_katalog'];
            $menuByKatalog[$idKat] = $row;
            if (in_array($idKat, self::AMBIGUOUS_IDS, true)) {
                $ambiguousFound[] = $idKat . ' (' . $row['nama_katalog'] . ')';
            }
            if (($row['ada_hpp'] ?? '') !== 'YA') {
                $noHppItems[] = $idKat . ' (' . $row['nama_katalog'] . ')';
            }
        }

        $rejectedDetails = [];
        $seenDetailKeys = [];
        $loadByEventDate = [];
        $sumOmzet = 0;
        $sumHpp = 0;
        $sumSurplus = 0;

        foreach ($details as $idx => $d) {
            $idKat = $d['id_katalog'] ?? '';
            $key = ($d['invoice_no'] ?? '') . '|' . ($d['transaction_date'] ?? '') . '|' . $idKat;
            if (!isset($menuByKatalog[$idKat])) {
                $rejectedDetails[] = ['row' => $idx + 2, 'reason' => "id_katalog {$idKat} tidak ditemukan di master"];
                continue;
            }
            if (isset($seenDetailKeys[$key])) {
                $rejectedDetails[] = ['row' => $idx + 2, 'reason' => "Duplikat kunci {$key}"];
                continue;
            }
            $seenDetailKeys[$key] = true;

            $evDate = $d['tanggal_acara'];
            $loadByEventDate[$evDate] = ($loadByEventDate[$evDate] ?? 0) + (int) $d['beban_porsi_pcs'];
            $sumOmzet += (int) $d['subtotal'];
            $sumHpp += (int) $d['hpp_total'];
            $sumSurplus += (int) $d['surplus_estimasi'];
        }

        $capacityViolations = [];
        foreach ($loadByEventDate as $dt => $load) {
            if ($load > 2500) {
                $capacityViolations[$dt] = $load;
            }
        }

        $existingMenus = Menu::whereIn('id_katalog', array_keys($menuByKatalog))->count();
        $existingHeaders = HistoricalTransaction::where('status_data', 'SINTETIS')->count();
        $existingDetails = HistoricalTransactionDetail::where('status_data', 'SINTETIS')->count();

        return [
            'dry_run'              => true,
            'counts'               => [
                'menus_input'    => count($menus),
                'hpp_input'      => count($hpps),
                'headers_input'  => count($headers),
                'details_input'  => count($details),
                'packages_input' => count($packages),
                'calendar_input' => count($calendar),
            ],
            'existing_in_db'       => [
                'menus'   => $existingMenus,
                'headers' => $existingHeaders,
                'details' => $existingDetails,
            ],
            'totals'               => [
                'omzet'               => $sumOmzet,
                'hpp'                 => $sumHpp,
                'surplus_estimasi'    => $sumSurplus,
                'total_beban'         => array_sum($loadByEventDate),
                'peak_daily_beban'    => !empty($loadByEventDate) ? max($loadByEventDate) : 0,
                'capacity_violations' => count($capacityViolations),
            ],
            'ambiguous_pairs'      => $ambiguousFound,
            'no_hpp_items'         => $noHppItems,
            'rejected_details'     => $rejectedDetails,
            'ready_to_commit'      => empty($rejectedDetails) && empty($capacityViolations),
        ];
    }

    /**
     * Impor atomik & idempoten ke database penelitian tanpa menonaktifkan FK.
     */
    public function commit(string $datasetDir, ?int $userId = null): array
    {
        $dry = $this->dryRun($datasetDir);
        if (!$dry['ready_to_commit']) {
            throw new \RuntimeException('Dry-run gagal: terdapat detail ditolak atau pelanggaran kapasitas.');
        }

        $menusRows = $this->readCsvAssoc($datasetDir . DIRECTORY_SEPARATOR . '01_MAPPING_MENU.csv');
        $hppRows = $this->readCsvAssoc($datasetDir . DIRECTORY_SEPARATOR . '02_HPP_ESTIMASI.csv');
        $headerRows = $this->readCsvAssoc($datasetDir . DIRECTORY_SEPARATOR . '03_HEADER_TRANSAKSI.csv');
        $detailRows = $this->readCsvAssoc($datasetDir . DIRECTORY_SEPARATOR . '04_DETAIL_IMPOR.csv');
        $packageRows = $this->readCsvAssoc($datasetDir . DIRECTORY_SEPARATOR . '05_PAKET_KATALOG.csv');
        $calendarRows = $this->readCsvAssoc($datasetDir . DIRECTORY_SEPARATOR . '07_KALENDER_KAPASITAS.csv');

        return DB::transaction(function () use ($menusRows, $hppRows, $headerRows, $detailRows, $packageRows, $calendarRows, $userId) {
            $stats = [
                'menus_inserted'    => 0,
                'menus_updated'     => 0,
                'hpp_inserted'      => 0,
                'hpp_updated'       => 0,
                'headers_inserted'  => 0,
                'headers_skipped'   => 0,
                'details_inserted'  => 0,
                'details_skipped'   => 0,
                'packages_upserted' => 0,
                'calendar_upserted' => 0,
            ];

            $batch = HistoricalImportBatch::firstOrCreate(
                ['batch_code' => self::BATCH_CODE],
                [
                    'source_filename' => 'ADELIA_INTEGRASI_V4',
                    'stored_path'     => 'dataset/ADELIA_INTEGRASI_V4',
                    'mode'            => 'append',
                    'status'          => 'committed',
                    'total_rows'      => count($detailRows),
                    'valid_rows'      => count($detailRows),
                    'duplicate_rows'  => 0,
                    'error_rows'      => 0,
                    'imported_by'     => $userId,
                    'committed_at'    => now(),
                    'notes'           => 'Integrasi dataset sintetis penelitian V4 (2023-2025).',
                ]
            );

            // 1. Kategori & Master Menu (213 entri berdasarkan id_katalog)
            $catCache = [];
            $menuIdMap = [];
            foreach ($menusRows as $m) {
                $catName = trim($m['kategori_usulan'] ?: 'Lainnya');
                $svcType = ($m['layanan_wsm'] === 'snack') ? 'snack' : 'makanan_utama';
                $catSlug = Str::slug($catName . '-' . $svcType);

                if (!isset($catCache[$catSlug])) {
                    $cat = MenuCategory::firstOrCreate(
                        ['slug' => $catSlug],
                        [
                            'name'         => $catName,
                            'service_type' => $svcType,
                            'is_active'    => true,
                        ]
                    );
                    $catCache[$catSlug] = $cat->id;
                }

                $idKat = $m['id_katalog'];
                $isAmbiguous = in_array($idKat, self::AMBIGUOUS_IDS, true);
                $componentType = $this->resolveComponentType($m);

                $existing = Menu::where('id_katalog', $idKat)->first();
                $payload = [
                    'name'             => $m['nama_katalog'],
                    'nama_impor_unik'  => $m['nama_impor_unik'],
                    'description'      => 'Entri katalog penelitian V4 (' . $idKat . ')',
                    'price'            => (int) $m['harga_min_rp'],
                    'harga_max_rp'     => (int) $m['harga_max_rp'],
                    'hpp'              => null, // Jangan isi HPP operasional
                    'category'         => $m['layanan_wsm'] === 'snack' ? 'snack' : 'makanan',
                    'menu_category_id' => $catCache[$catSlug],
                    'component_type'   => $componentType,
                    'layanan_wsm'      => $m['layanan_wsm'] !== '' ? $m['layanan_wsm'] : null,
                    'satuan'           => $m['satuan'],
                    'halaman_pdf'      => $m['halaman_pdf'] !== '' ? (int) $m['halaman_pdf'] : null,
                    'faktor_kapasitas' => (float) $m['faktor_kapasitas'],
                    'status_variant'   => $isAmbiguous ? 'BELUM_TERVALIDASI' : 'TERPETAKAN_V4',
                    'provenance'       => $m['status_sumber'],
                    'is_active'        => true,
                    'is_demo'          => true,
                ];

                if ($existing) {
                    $existing->update($payload);
                    $menuIdMap[$idKat] = $existing->id;
                    $stats['menus_updated']++;
                } else {
                    $created = Menu::create(array_merge(['id_katalog' => $idKat], $payload));
                    $menuIdMap[$idKat] = $created->id;
                    $stats['menus_inserted']++;
                }
            }

            // 2. HPP Estimasi (206 entri, is_actual = 0, provenance = ESTIMASI_SIMULASI)
            foreach ($hppRows as $h) {
                $idKat = $h['id_katalog'];
                $menuId = $menuIdMap[$idKat] ?? null;
                if (!$menuId) {
                    continue;
                }

                $existingHpp = MenuHppHistory::where('menu_id', $menuId)
                    ->where('provenance', $h['status_sumber'])
                    ->whereDate('effective_from', $h['periode_mulai'])
                    ->first();

                $hppPayload = [
                    'ingredient_cost'         => (int) $h['ingredient_cost'],
                    'packaging_cost'          => (int) $h['packaging_cost'],
                    'direct_labor_cost'       => (int) $h['direct_labor_cost'],
                    'overhead_cost'           => (int) $h['overhead_cost'],
                    'total_hpp'               => (int) $h['total_hpp'],
                    'nonproduksi_estimasi_rp' => (int) $h['nonproduksi_estimasi_rp'],
                    'surplus_estimasi_rp'     => (int) $h['surplus_estimasi_rp'],
                    'effective_to'            => $h['periode_akhir'],
                    'is_actual'               => false,
                    'notes'                   => "Estimasi simulasi V4 ({$idKat})",
                    'created_by'              => $userId,
                ];

                if ($existingHpp) {
                    $existingHpp->update($hppPayload);
                    $stats['hpp_updated']++;
                } else {
                    MenuHppHistory::create(array_merge([
                        'menu_id'        => $menuId,
                        'effective_from' => $h['periode_mulai'],
                        'provenance'     => $h['status_sumber'],
                    ], $hppPayload));
                    $stats['hpp_inserted']++;
                }
            }

            // 3. Header Transaksi (1500 entri unik invoice_no + transaction_date)
            $txIdMap = [];
            foreach ($headerRows as $hdr) {
                $txKey = $hdr['invoice_no'] . '|' . $hdr['transaction_date'];
                $existingTx = HistoricalTransaction::where('invoice_no', $hdr['invoice_no'])
                    ->whereDate('transaction_date', $hdr['transaction_date'])
                    ->first();

                if ($existingTx) {
                    $txIdMap[$txKey] = $existingTx->id;
                    $stats['headers_skipped']++;
                } else {
                    $tx = HistoricalTransaction::create([
                        'import_batch_id'      => $batch->id,
                        'invoice_no'           => $hdr['invoice_no'],
                        'transaction_date'     => $hdr['transaction_date'],
                        'tanggal_pesan'        => $hdr['tanggal_pesan'],
                        'tahun_acara'          => (int) $hdr['tahun_acara'],
                        'jenis_pesanan'        => $hdr['jenis_pesanan'],
                        'kegiatan_simulasi'    => $hdr['kegiatan_simulasi'],
                        'periode_kalender'     => $hdr['periode_kalender'],
                        'unit_pesanan'         => (int) $hdr['unit_pesanan'],
                        'beban_porsi_pcs'      => (int) $hdr['beban_porsi_pcs'],
                        'customer_type'        => strtolower($hdr['kegiatan_simulasi']),
                        'status'               => 'completed',
                        'total_amount'         => (int) $hdr['total_rp'],
                        'hpp_total_rp'         => (int) $hdr['hpp_total_rp'],
                        'nonproduksi_total_rp' => (int) $hdr['nonproduksi_total_rp'],
                        'surplus_estimasi_rp'  => (int) $hdr['surplus_estimasi_rp'],
                        'lead_time_hari'       => (int) $hdr['lead_time_hari'],
                        'is_test'              => true,
                        'status_data'          => $hdr['status_data'],
                    ]);
                    $txIdMap[$txKey] = $tx->id;
                    $stats['headers_inserted']++;
                }
            }

            // 4. Detail Transaksi (3198 entri unik per header + id_katalog)
            foreach ($detailRows as $idx => $det) {
                $txKey = $det['invoice_no'] . '|' . $det['transaction_date'];
                $txId = $txIdMap[$txKey] ?? null;
                $idKat = $det['id_katalog'];
                $menuId = $menuIdMap[$idKat] ?? null;

                $exists = HistoricalTransactionDetail::where('historical_transaction_id', $txId)
                    ->where('id_katalog', $idKat)
                    ->exists();

                if ($exists) {
                    $stats['details_skipped']++;
                    continue;
                }

                HistoricalTransactionDetail::create([
                    'historical_transaction_id' => $txId,
                    'import_batch_id'           => $batch->id,
                    'menu_id'                   => $menuId,
                    'id_katalog'                => $idKat,
                    'menu_name'                 => $det['menu_name'],
                    'nama_katalog'              => $det['nama_katalog'],
                    'qty'                       => (int) $det['qty'],
                    'unit'                      => 'pcs',
                    'unit_price'                => (int) $det['unit_price'],
                    'discount'                  => (int) $det['discount'],
                    'subtotal'                  => (int) $det['subtotal'],
                    'hpp_unit'                  => (int) $det['hpp_unit'],
                    'hpp_total'                 => (int) $det['hpp_total'],
                    'nonproduksi_unit'          => (int) $det['nonproduksi_unit'],
                    'nonproduksi_total'         => (int) $det['nonproduksi_total'],
                    'surplus_estimasi'          => (int) $det['surplus_estimasi'],
                    'faktor_kapasitas'          => (float) $det['faktor_kapasitas'],
                    'beban_porsi_pcs'           => (int) $det['beban_porsi_pcs'],
                    'source_row_number'         => $idx + 2,
                    'validation_status'         => 'valid',
                    'status_data'               => $det['status_data'],
                    'tanggal_pesan'             => $det['tanggal_pesan'],
                    'tanggal_acara'             => $det['tanggal_acara'],
                    'kategori'                  => $det['kategori'],
                ]);
                $stats['details_inserted']++;
            }

            // 5. Kalender Kapasitas Penelitian (1096 tanggal)
            foreach ($calendarRows as $cal) {
                DB::table('research_calendar_capacities')->updateOrInsert(
                    ['tanggal' => $cal['tanggal']],
                    [
                        'hari'                => $cal['hari'],
                        'hari_besar_terpilih' => $cal['hari_besar_terpilih'] ?: null,
                        'periode_simulasi'    => $cal['periode_simulasi'],
                        'bobot_permintaan'    => (float) $cal['bobot_permintaan'],
                        'jumlah_pesanan'      => (int) $cal['jumlah_pesanan'],
                        'beban_porsi_pcs'     => (int) $cal['beban_porsi_pcs'],
                        'kapasitas_maks'      => (int) $cal['kapasitas_maks'],
                        'sisa_kapasitas'      => (int) $cal['sisa_kapasitas'],
                        'status'              => $cal['status'],
                        'batch_code'          => self::BATCH_CODE,
                        'updated_at'          => now(),
                        'created_at'          => now(),
                    ]
                );
                $stats['calendar_upserted']++;
            }

            // 6. Paket Katalog Sumber V1 (34 entri untuk referensi staging, bukan component_options siap optimasi)
            foreach ($packageRows as $pkg) {
                DB::table('research_catalog_packages')->updateOrInsert(
                    ['id_katalog' => $pkg['id_katalog']],
                    [
                        'nama_paket'            => $pkg['nama_paket'],
                        'jenis'                 => $pkg['jenis'],
                        'harga_dasar_min_rp'    => (int) $pkg['harga_dasar_min_rp'],
                        'harga_dasar_max_rp'    => (int) $pkg['harga_dasar_max_rp'],
                        'satuan'                => $pkg['satuan'],
                        'halaman_pdf'           => $pkg['halaman_pdf'] !== '' ? (int) $pkg['halaman_pdf'] : null,
                        'komposisi_katalog'     => $pkg['komposisi_katalog'],
                        'opsi_tambahan'         => $pkg['opsi_tambahan'],
                        'sumber'                => $pkg['sumber'],
                        'status_komponen'       => $pkg['status_komponen'],
                        'status_harga_komponen' => $pkg['status_harga_komponen'],
                        'batch_code'            => self::BATCH_CODE,
                        'updated_at'            => now(),
                        'created_at'            => now(),
                    ]
                );
                $stats['packages_upserted']++;
            }

            return [
                'success'    => true,
                'batch_id'   => $batch->id,
                'batch_code' => $batch->batch_code,
                'stats'      => $stats,
            ];
        });
    }

    /**
     * Rollback seluruh batch integrasi V4 secara atomik.
     */
    public function rollback(string $batchCode = self::BATCH_CODE): array
    {
        $batch = HistoricalImportBatch::where('batch_code', $batchCode)->first();
        if (!$batch) {
            return ['success' => false, 'message' => 'Batch V4 tidak ditemukan.'];
        }

        return DB::transaction(function () use ($batch, $batchCode) {
            $deletedDetails = HistoricalTransactionDetail::where('import_batch_id', $batch->id)->delete();
            $deletedHeaders = HistoricalTransaction::where('import_batch_id', $batch->id)->delete();
            $deletedCalendar = DB::table('research_calendar_capacities')->where('batch_code', $batchCode)->delete();
            $deletedPackages = DB::table('research_catalog_packages')->where('batch_code', $batchCode)->delete();
            $deletedHpp = MenuHppHistory::where('provenance', 'ESTIMASI_SIMULASI')->delete();

            $batch->update([
                'status'         => 'rolled_back',
                'rolled_back_at' => now(),
            ]);

            return [
                'success'          => true,
                'deleted_details'  => $deletedDetails,
                'deleted_headers'  => $deletedHeaders,
                'deleted_calendar' => $deletedCalendar,
                'deleted_packages' => $deletedPackages,
                'deleted_hpp'      => $deletedHpp,
            ];
        });
    }

    private function resolveComponentType(array $row): string
    {
        if (($row['layanan_wsm'] ?? '') === 'snack') {
            return 'snack';
        }
        $name = strtolower($row['nama_katalog'] ?? '');
        if (str_contains($name, 'nasi kuning') || str_contains($name, 'nasi uduk')) {
            return 'karbohidrat';
        }
        if (str_contains($name, 'nasi box') || str_contains($name, 'ayam') || str_contains($name, 'ikan') || str_contains($name, 'bandeng')) {
            return 'lauk_utama';
        }
        return 'paket_lengkap';
    }

    private function readCsvAssoc(string $path): array
    {
        $handle = fopen($path, 'r');
        if (!$handle) {
            throw new \RuntimeException("Gagal membuka file CSV: {$path}");
        }

        $firstLine = fgets($handle);
        $firstLine = preg_replace('/^\xEF\xBB\xBF/', '', (string) $firstLine);
        $headers = str_getcsv(trim($firstLine), ',');

        $rows = [];
        while (($data = fgetcsv($handle, 8192, ',')) !== false) {
            if (count($data) !== count($headers)) {
                continue;
            }
            $rows[] = array_combine($headers, array_map('trim', $data));
        }
        fclose($handle);
        return $rows;
    }
}
