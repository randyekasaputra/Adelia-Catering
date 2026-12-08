<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OptimizationRun extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'total_budget'        => 'integer',
        'portions'            => 'integer',
        'budget_per_unit'     => 'integer',
        'parameters_json'     => 'array',
        'dp_states_evaluated' => 'integer',
        'execution_time_ms'   => 'double',
        'is_test'             => 'boolean',
    ];

    public function result()
    {
        return $this->hasOne(OptimizationResult::class);
    }

    public function template()
    {
        return $this->belongsTo(PackageTemplate::class, 'package_template_id');
    }

    public function weightConfiguration()
    {
        return $this->belongsTo(WsmWeightConfiguration::class, 'wsm_weight_configuration_id');
    }
}
