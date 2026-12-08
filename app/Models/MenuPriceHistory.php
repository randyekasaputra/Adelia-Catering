<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MenuPriceHistory extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'price'          => 'integer',
        'effective_from' => 'date',
        'effective_to'   => 'date',
    ];

    public function menu()
    {
        return $this->belongsTo(Menu::class);
    }
}
