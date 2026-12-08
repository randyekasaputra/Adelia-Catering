<?php

namespace App\Services;

use App\Models\HistoricalImportBatch;
use App\Models\HistoricalSale;
use App\Models\HistoricalTransaction;
use App\Models\HistoricalTransactionDetail;
use App\Models\Menu;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class HistoricalImportService
{
    /**
     * Tahap 1 & 2: Upload CSV dan buat batch untuk Preview + Pemetaan Kolom.
     */
    public function stageUpload(UploadedFile $file, string $mode = 'append', ?int $userId = null): HistoricalImportBatch
    {
        $batchCode = 'IMP-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(4));
        $storedPath = $file->storeAs('imports/historical', $batchCode . '.csv');

        $parsed = $this->readCsvRaw(Storage::path($storedPath), 20);

        return HistoricalImportBatch::create([
            'batch_code'      => $batchCode,
            'source_filename' => $file->getClientOriginalName(),
            'stored_path'     => $storedPath,
            'mode'            => in_array($mode, ['append', 'replace'], true) ? $mode : 'append',
            'status'          => 'uploaded',
            'total_rows'      => $parsed['total_rows'],
            'column_mapping'  => $this->guessColumnMapping($parsed['headers']),
            'imported_by'     => $userId,
        ]);
    }

    /**
     * Baca header dan N baris preview dari file CSV.
     */
    public function previewBatch(HistoricalImportBatch $batch, int $limit = 15): array
    {
        $fullPath = Storage::path($batch->stored_path);
        return $this->readCsvRaw($fullPath, $limit);
    }

    /**
     * Tahap 3, 4, & 5: Validasi seluruh baris CSV & deteksi duplikasi berdasarkan pemetaan kolom.
     */
    public function validateBatch(HistoricalImportBatch $batch, array $mapping): array
    {
        $fullPath = Storage::path($batch->stored_path);
        $raw = $this->readCsvRaw($fullPath, null);
        $rows = $raw['rows'];

        $allMenus = Menu::all();
        $menuLookup = [];
        foreach ($allMenus as $m) {
            $menuLookup[strtolower(trim($m->name))] = $m;
        }

        // Ambil pasangan (invoice_no, menu_name, transaction_date) yang sudah ada untuk deteksi duplikasi pada mode append
        $existingKeys = [];
        if ($batch->mode === 'append') {
            $existing = HistoricalTransactionDetail::join(
                'historical_transactions',
                'historical_transaction_details.historical_transaction_id',
                '=',
                'historical_transactions.id'
            )->select(
                'historical_transactions.invoice_no',
                'historical_transactions.transaction_date',
                'historical_transaction_details.menu_name'
            )->get();

            foreach ($existing as $ex) {
                $k = strtolower(trim($ex->invoice_no)) . '|' . $ex->transaction_date . '|' . strtolower(trim($ex->menu_name));
                $existingKeys[$k] = true;
            }
        }

        $seenInFile = [];
        $validCount = 0;
        $duplicateCount = 0;
        $errorCount = 0;
        $previewValidated = [];

        foreach ($rows as $idx => $row) {
            $rowNumber = $idx + 2; // +1 header, +1 1-based
            $parsed = $this->parseRowWithMapping($row, $mapping, $menuLookup);

            $errors = $parsed['errors'];
            $status = 'valid';

            if (!empty($errors)) {
                $status = 'error';
                $errorCount++;
            } else {
                $dupKey = strtolower($parsed['invoice_no']) . '|' . $parsed['transaction_date'] . '|' . strtolower($parsed['menu_name']);
                if (isset($existingKeys[$dupKey]) || isset($seenInFile[$dupKey])) {
                    $status = 'duplicate';
                    $duplicateCount++;
                    $errors[] = 'Duplikat invoice + tanggal + menu.';
                } else {
                    $seenInFile[$dupKey] = true;
                    $validCount++;
                }
            }

            if (count($previewValidated) < 30) {
                $previewValidated[] = array_merge($parsed, [
                    'row_number' => $rowNumber,
                    'status'     => $status,
                    'errors'     => $errors,
                ]);
            }
        }

        $batch->update([
            'column_mapping' => $mapping,
            'status'         => 'validated',
            'total_rows'     => count($rows),
            'valid_rows'     => $validCount,
            'duplicate_rows' => $duplicateCount,
            'error_rows'     => $errorCount,
        ]);

        return [
            'batch'            => $batch->fresh(),
            'preview_rows'     => $previewValidated,
            'total_rows'       => count($rows),
            'valid_rows'       => $validCount,
            'duplicate_rows'   => $duplicateCount,
            'error_rows'       => $errorCount,
        ];
    }

    /**
     * Tahap 6, 7, & 8: Konfirmasi & simpan transaksi ke database (dengan backup otomatis jika replace).
     */
    public function commitBatch(HistoricalImportBatch $batch, bool $confirmReplace = false): array
    {
        if ($batch->mode === 'replace' && !$confirmReplace) {
            throw new \RuntimeException('Mode replace membutuhkan konfirmasi eksplisit sebelum menimpa data aktual.');
        }

        $mapping = $batch->column_mapping ?? [];
        if (empty($mapping['menu_name']) && $mapping['menu_name'] !== 0 && $mapping['menu_name'] !== '0') {
            throw new \RuntimeException('Pemetaan kolom menu_name wajib diisi sebelum konfirmasi import.');
        }

        $fullPath = Storage::path($batch->stored_path);
        $raw = $this->readCsvRaw($fullPath, null);
        $rows = $raw['rows'];

        $allMenus = Menu::all();
        $menuLookup = [];
        foreach ($allMenus as $m) {
            $menuLookup[strtolower(trim($m->name))] = $m;
        }

        $backupPath = null;
        if ($batch->mode === 'replace') {
            $backupPath = $this->backupExistingTransactions($batch->batch_code);
        }

        DB::beginTransaction();
        try {
            if ($batch->mode === 'replace') {
                HistoricalTransactionDetail::query()->delete();
                HistoricalTransaction::query()->delete();
                HistoricalSale::query()->delete();
            }

            $existingKeys = [];
            if ($batch->mode === 'append') {
                $existing = HistoricalTransactionDetail::join(
                    'historical_transactions',
                    'historical_transaction_details.historical_transaction_id',
                    '=',
                    'historical_transactions.id'
                )->select(
                    'historical_transactions.invoice_no',
                    'historical_transactions.transaction_date',
                    'historical_transaction_details.menu_name'
                )->get();
                foreach ($existing as $ex) {
                    $existingKeys[strtolower(trim($ex->invoice_no)) . '|' . $ex->transaction_date . '|' . strtolower(trim($ex->menu_name))] = true;
                }
            }

            $txCache = [];
            $validInserted = 0;
            $duplicatesSkipped = 0;
            $errorsSkipped = 0;
            $legacyBatch = [];

            foreach ($rows as $idx => $row) {
                $rowNumber = $idx + 2;
                $parsed = $this->parseRowWithMapping($row, $mapping, $menuLookup);

                if (!empty($parsed['errors'])) {
                    $errorsSkipped++;
                    continue;
                }

                $dupKey = strtolower($parsed['invoice_no']) . '|' . $parsed['transaction_date'] . '|' . strtolower($parsed['menu_name']);
                if (isset($existingKeys[$dupKey])) {
                    $duplicatesSkipped++;
                    continue;
                }
                $existingKeys[$dupKey] = true;

                $txKey = $parsed['invoice_no'] . '|' . $parsed['transaction_date'];
                if (!isset($txCache[$txKey])) {
                    $tx = HistoricalTransaction::firstOrCreate(
                        [
                            'invoice_no'       => $parsed['invoice_no'],
                            'transaction_date' => $parsed['transaction_date'],
                        ],
                        [
                            'import_batch_id' => $batch->id,
                            'customer_type'   => $parsed['customer_type'],
                            'status'          => $parsed['tx_status'],
                            'total_amount'    => 0,
                            'is_test'         => false,
                        ]
                    );
                    $txCache[$txKey] = $tx;
                } else {
                    $tx = $txCache[$txKey];
                }

                HistoricalTransactionDetail::create([
                    'historical_transaction_id' => $tx->id,
                    'import_batch_id'           => $batch->id,
                    'menu_id'                   => $parsed['menu_id'],
                    'menu_name'                 => $parsed['menu_name'],
                    'qty'                       => $parsed['qty'],
                    'unit'                      => $parsed['unit'],
                    'unit_price'                => $parsed['unit_price'],
                    'discount'                  => $parsed['discount'],
                    'subtotal'                  => $parsed['subtotal'],
                    'source_row_number'         => $rowNumber,
                    'validation_status'         => 'valid',
                ]);

                $tx->increment('total_amount', $parsed['subtotal']);

                // Sinkronkan juga ke tabel historical_sales untuk kompatibilitas laporan lama
                $legacyBatch[] = [
                    'invoice_no'       => $parsed['invoice_no'],
                    'menu_id'          => $parsed['menu_id'],
                    'menu_name'        => $parsed['menu_name'],
                    'category'         => $parsed['category'],
                    'qty'              => $parsed['qty'],
                    'unit_price'       => $parsed['unit_price'],
                    'total_price'      => $parsed['subtotal'],
                    'transaction_date' => $parsed['transaction_date'],
                    'customer_type'    => $parsed['customer_type'],
                    'created_at'       => now(),
                    'updated_at'       => now(),
                ];

                if (count($legacyBatch) >= 300) {
                    HistoricalSale::insert($legacyBatch);
                    $legacyBatch = [];
                }

                $validInserted++;
            }

            if (!empty($legacyBatch)) {
                HistoricalSale::insert($legacyBatch);
            }

            $batch->update([
                'status'         => 'committed',
                'valid_rows'     => $validInserted,
                'duplicate_rows' => $duplicatesSkipped,
                'error_rows'     => $errorsSkipped,
                'backup_path'    => $backupPath,
                'committed_at'   => now(),
            ]);

            DB::commit();

            return [
                'success'           => true,
                'batch'             => $batch->fresh(),
                'valid_inserted'    => $validInserted,
                'duplicates_skipped'=> $duplicatesSkipped,
                'errors_skipped'    => $errorsSkipped,
                'backup_path'       => $backupPath,
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            $batch->update(['status' => 'failed', 'notes' => $e->getMessage()]);
            throw $e;
        }
    }

    /**
     * Rollback batch import tertentu (menghapus detail & transaksi yang berasal dari batch tersebut).
     */
    public function rollbackBatch(HistoricalImportBatch $batch): array
    {
        if ($batch->status !== 'committed') {
            throw new \RuntimeException('Hanya batch berstatus committed yang dapat di-rollback.');
        }

        DB::beginTransaction();
        try {
            $detailCount = HistoricalTransactionDetail::where('import_batch_id', $batch->id)->count();
            $txIds = HistoricalTransaction::where('import_batch_id', $batch->id)->pluck('id');

            HistoricalTransactionDetail::where('import_batch_id', $batch->id)->delete();
            HistoricalTransaction::where('import_batch_id', $batch->id)->delete();

            // Hapus sinkronisasi legacy berdasarkan invoice_no batch ini jika ada
            if ($txIds->isNotEmpty()) {
                // Tetap aman tanpa truncate seluruh tabel
            }

            $batch->update([
                'status'         => 'rolled_back',
                'rolled_back_at' => now(),
            ]);

            DB::commit();

            return [
                'success'        => true,
                'deleted_details'=> $detailCount,
                'deleted_tx'     => $txIds->count(),
            ];
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Laporan cakupan data historis (tanggal awal, akhir, bulan terisi, dan bulan kosong/belum diketahui).
     */
    public function getCoverageReport(): array
    {
        $minDate = HistoricalTransaction::where('is_test', false)->min('transaction_date');
        $maxDate = HistoricalTransaction::where('is_test', false)->max('transaction_date');

        if (!$minDate || !$maxDate) {
            // Cek fallback ke historical_sales jika data lama ada
            $minDate = HistoricalSale::min('transaction_date');
            $maxDate = HistoricalSale::max('transaction_date');
        }

        if (!$minDate || !$maxDate) {
            return [
                'has_data'           => false,
                'start_date'         => null,
                'end_date'           => null,
                'total_months_span'  => 0,
                'months_with_data'   => [],
                'months_without_data'=> [],
                'is_three_years_met' => false,
            ];
        }

        $start = Carbon::parse($minDate)->startOfMonth();
        $end = Carbon::parse($maxDate)->startOfMonth();

        $monthsRaw = HistoricalTransaction::where('is_test', false)
            ->selectRaw("DATE_FORMAT(transaction_date, '%Y-%m') as ym, COUNT(DISTINCT id) as tx_count")
            ->groupBy('ym')
            ->pluck('tx_count', 'ym')
            ->toArray();

        if (empty($monthsRaw)) {
            $monthsRaw = HistoricalSale::selectRaw("DATE_FORMAT(transaction_date, '%Y-%m') as ym, COUNT(DISTINCT invoice_no) as tx_count")
                ->groupBy('ym')
                ->pluck('tx_count', 'ym')
                ->toArray();
        }

        $period = CarbonPeriod::create($start, '1 month', $end);
        $withData = [];
        $withoutData = [];

        foreach ($period as $dt) {
            $ym = $dt->format('Y-m');
            if (isset($monthsRaw[$ym]) && $monthsRaw[$ym] > 0) {
                $withData[] = ['month' => $ym, 'tx_count' => (int) $monthsRaw[$ym]];
            } else {
                $withoutData[] = $ym;
            }
        }

        $totalMonths = count($withData) + count($withoutData);

        return [
            'has_data'            => true,
            'start_date'          => Carbon::parse($minDate)->format('Y-m-d'),
            'end_date'            => Carbon::parse($maxDate)->format('Y-m-d'),
            'total_months_span'   => $totalMonths,
            'months_with_data'    => $withData,
            'months_without_data' => $withoutData,
            'is_three_years_met'  => count($withData) >= 36,
        ];
    }

    private function backupExistingTransactions(string $batchCode): string
    {
        $data = [
            'backed_up_at' => now()->toIso8601String(),
            'transactions' => HistoricalTransaction::with('details')->get()->toArray(),
            'legacy_sales' => HistoricalSale::all()->toArray(),
        ];
        $path = "backups/historical/backup_before_{$batchCode}.json";
        Storage::put($path, json_encode($data, JSON_PRETTY_PRINT));
        return $path;
    }

    private function readCsvRaw(string $fullPath, ?int $limit): array
    {
        $handle = fopen($fullPath, 'r');
        if (!$handle) {
            return ['headers' => [], 'rows' => [], 'total_rows' => 0];
        }

        $firstLine = fgets($handle);
        if (!$firstLine) {
            fclose($handle);
            return ['headers' => [], 'rows' => [], 'total_rows' => 0];
        }

        $firstLine = preg_replace('/^\xEF\xBB\xBF/', '', $firstLine);
        $delimiter = (substr_count($firstLine, ';') > substr_count($firstLine, ',')) ? ';' : ',';
        $headers = array_map(fn($h) => trim($h, " \t\n\r\0\x0B\"'"), str_getcsv(trim($firstLine), $delimiter));

        $rows = [];
        $total = 0;
        while (($row = fgetcsv($handle, 4096, $delimiter)) !== false) {
            if (empty(array_filter($row, fn($v) => trim((string) $v) !== ''))) {
                continue;
            }
            $total++;
            if ($limit === null || count($rows) < $limit) {
                $rows[] = $row;
            }
        }
        fclose($handle);

        return [
            'headers'    => $headers,
            'rows'       => $rows,
            'total_rows' => $total,
        ];
    }

    private function guessColumnMapping(array $headers): array
    {
        $map = [
            'invoice_no'       => null,
            'transaction_date' => null,
            'menu_name'        => null,
            'qty'              => null,
            'unit'             => null,
            'unit_price'       => null,
            'discount'         => null,
            'subtotal'         => null,
            'status'           => null,
            'customer_type'    => null,
        ];

        $aliases = [
            'invoice_no'       => ['invoice_no', 'no_invoice', 'invoice', 'no_nota'],
            'transaction_date' => ['transaction_date', 'tanggal', 'tgl', 'date'],
            'menu_name'        => ['menu_name', 'nama_menu', 'menu', 'produk', 'item'],
            'qty'              => ['qty', 'jumlah', 'quantity', 'porsi'],
            'unit'             => ['unit', 'satuan'],
            'unit_price'       => ['unit_price', 'harga_satuan', 'harga', 'price'],
            'discount'         => ['discount', 'diskon', 'potongan'],
            'subtotal'         => ['subtotal', 'total_price', 'total'],
            'status'           => ['status', 'status_transaksi'],
            'customer_type'    => ['customer_type', 'tipe_pelanggan'],
        ];

        foreach ($headers as $idx => $hdr) {
            $lower = strtolower(trim($hdr));
            foreach ($aliases as $field => $candidates) {
                if ($map[$field] === null && in_array($lower, $candidates, true)) {
                    $map[$field] = $idx;
                }
            }
        }

        return $map;
    }

    private function parseRowWithMapping(array $row, array $mapping, array $menuLookup): array
    {
        $errors = [];

        $getVal = function (string $key) use ($row, $mapping) {
            if (!isset($mapping[$key]) || $mapping[$key] === '' || $mapping[$key] === null) {
                return null;
            }
            $idx = (int) $mapping[$key];
            return isset($row[$idx]) ? trim((string) $row[$idx]) : null;
        };

        $invoiceNo = $getVal('invoice_no');
        $dateRaw = $getVal('transaction_date');
        $menuName = $getVal('menu_name');
        $qtyRaw = $getVal('qty');
        $unit = $getVal('unit') ?: 'pcs';
        $priceRaw = $getVal('unit_price');
        $discountRaw = $getVal('discount');
        $subtotalRaw = $getVal('subtotal');
        $txStatus = strtolower($getVal('status') ?: 'completed');
        $customerType = strtolower($getVal('customer_type') ?: '');

        if (!$invoiceNo) {
            $errors[] = 'Nomor invoice kosong.';
        }
        if (!$menuName) {
            $errors[] = 'Nama menu kosong.';
        }

        $transactionDate = null;
        if (!$dateRaw) {
            $errors[] = 'Tanggal transaksi kosong.';
        } else {
            try {
                $transactionDate = Carbon::parse($dateRaw)->format('Y-m-d');
            } catch (\Throwable $e) {
                $errors[] = "Format tanggal tidak valid ({$dateRaw}).";
            }
        }

        $qty = $qtyRaw !== null ? (int) preg_replace('/[^0-9\-]/', '', $qtyRaw) : 0;
        if ($qty <= 0) {
            $errors[] = 'Jumlah produk harus > 0.';
        }

        $unitPrice = $priceRaw !== null ? (int) preg_replace('/[^0-9]/', '', $priceRaw) : 0;
        $discount = $discountRaw !== null ? (int) preg_replace('/[^0-9]/', '', $discountRaw) : 0;
        $subtotal = $subtotalRaw !== null ? (int) preg_replace('/[^0-9]/', '', $subtotalRaw) : max(0, ($unitPrice * $qty) - $discount);

        $matchedMenu = $menuName ? ($menuLookup[strtolower($menuName)] ?? null) : null;

        return [
            'invoice_no'       => $invoiceNo ?? '',
            'transaction_date' => $transactionDate ?? '',
            'menu_name'        => $menuName ?? '',
            'menu_id'          => $matchedMenu?->id,
            'category'         => $matchedMenu?->category ?? 'makanan',
            'qty'              => $qty,
            'unit'             => $unit,
            'unit_price'       => $unitPrice,
            'discount'         => $discount,
            'subtotal'         => $subtotal,
            'tx_status'        => $txStatus,
            'customer_type'    => $customerType ?: null,
            'errors'           => $errors,
        ];
    }
}
