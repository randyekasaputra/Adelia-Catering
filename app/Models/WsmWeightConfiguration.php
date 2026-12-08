<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WsmWeightConfiguration extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'alpha_volume'      => 'double',
        'beta_frequency'    => 'double',
        'w1_popularity'     => 'double',
        'w2_profit'         => 'double',
        'is_final_research' => 'boolean',
    ];

    public function results()
    {
        return $this->hasMany(WsmCalculationResult::class, 'wsm_weight_configuration_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
