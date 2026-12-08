<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OptimizationResultItem extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'qty_per_unit'     => 'integer',
        'unit_price'       => 'integer',
        'price_adjustment' => 'integer',
        'utility_score'    => 'double',
        'is_skipped'       => 'boolean',
        'is_replaced'      => 'boolean',
    ];

    public function result()
    {
        return $this->belongsTo(OptimizationResult::class, 'optimization_result_id');
    }

    public function group()
    {
        return $this->belongsTo(ComponentGroup::class, 'component_group_id');
    }

    public function menu()
    {
        return $this->belongsTo(Menu::class);
    }
}
