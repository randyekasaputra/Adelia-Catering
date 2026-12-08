<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HistoricalImportBatch extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'column_mapping' => 'array',
        'committed_at'   => 'datetime',
        'rolled_back_at' => 'datetime',
    ];

    public function transactions()
    {
        return $this->hasMany(HistoricalTransaction::class, 'import_batch_id');
    }

    public function details()
    {
        return $this->hasMany(HistoricalTransactionDetail::class, 'import_batch_id');
    }

    public function importer()
    {
        return $this->belongsTo(User::class, 'imported_by');
    }
}
