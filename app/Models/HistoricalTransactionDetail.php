<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HistoricalTransactionDetail extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'qty'        => 'integer',
        'unit_price' => 'integer',
        'discount'   => 'integer',
        'subtotal'   => 'integer',
    ];

    public function transaction()
    {
        return $this->belongsTo(HistoricalTransaction::class, 'historical_transaction_id');
    }

    public function menu()
    {
        return $this->belongsTo(Menu::class);
    }
}
