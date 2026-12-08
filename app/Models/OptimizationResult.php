<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OptimizationResult extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'total_price_per_unit'      => 'integer',
        'total_price_all'           => 'integer',
        'remaining_budget_per_unit' => 'integer',
        'remaining_budget_all'      => 'integer',
        'total_hpp_per_unit'        => 'integer',
        'total_utility'             => 'double',
        'average_utility'           => 'double',
        'backtracking_trace_json'   => 'array',
    ];

    public function run()
    {
        return $this->belongsTo(OptimizationRun::class, 'optimization_run_id');
    }

    public function items()
    {
        return $this->hasMany(OptimizationResultItem::class);
    }
}
