<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WsmCalculationResult extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'period_start'       => 'date',
        'period_end'         => 'date',
        'total_qty_sold'     => 'integer',
        'total_transactions' => 'integer',
        'selling_price'      => 'integer',
        'hpp_used'           => 'integer',
        'profit_per_unit'    => 'integer',
        'norm_popularity'    => 'double',
        'norm_profit'        => 'double',
        'popularity_score'   => 'double',
        'utility_score'      => 'double',
        'calculated_at'      => 'datetime',
    ];

    public function configuration()
    {
        return $this->belongsTo(WsmWeightConfiguration::class, 'wsm_weight_configuration_id');
    }

    public function menu()
    {
        return $this->belongsTo(Menu::class);
    }
}
