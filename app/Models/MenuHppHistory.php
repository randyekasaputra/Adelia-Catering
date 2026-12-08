<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MenuHppHistory extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'ingredient_cost'   => 'integer',
        'packaging_cost'    => 'integer',
        'direct_labor_cost' => 'integer',
        'overhead_cost'     => 'integer',
        'total_hpp'         => 'integer',
        'effective_from'    => 'date',
        'effective_to'      => 'date',
        'is_actual'         => 'boolean',
    ];

    public function menu()
    {
        return $this->belongsTo(Menu::class);
    }

    public function components()
    {
        return $this->hasMany(MenuHppComponent::class, 'menu_hpp_history_id');
    }
}
