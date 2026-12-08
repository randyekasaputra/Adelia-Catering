<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'gross_amount' => 'integer',
        'payload_json' => 'array',
        'paid_at'      => 'datetime',
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
