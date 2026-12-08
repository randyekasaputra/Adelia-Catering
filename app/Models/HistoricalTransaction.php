<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HistoricalTransaction extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'transaction_date' => 'date',
        'total_amount'     => 'integer',
        'is_test'          => 'boolean',
    ];

    public function batch()
    {
        return $this->belongsTo(HistoricalImportBatch::class, 'import_batch_id');
    }

    public function details()
    {
        return $this->hasMany(HistoricalTransactionDetail::class, 'historical_transaction_id');
    }
}
