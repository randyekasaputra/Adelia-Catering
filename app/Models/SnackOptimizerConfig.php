<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SnackOptimizerConfig extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'min_total_pcs'       => 'integer',
        'max_total_pcs'       => 'integer',
        'max_qty_per_item'    => 'integer',
        'min_unique_items'    => 'integer',
        'category_rules_json' => 'array',
        'is_active'           => 'boolean',
    ];
}
