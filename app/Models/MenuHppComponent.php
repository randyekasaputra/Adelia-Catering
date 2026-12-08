<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MenuHppComponent extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'usage_qty'      => 'double',
        'purchase_price' => 'integer',
        'usage_cost'     => 'integer',
    ];

    public function hppHistory()
    {
        return $this->belongsTo(MenuHppHistory::class, 'menu_hpp_history_id');
    }
}
