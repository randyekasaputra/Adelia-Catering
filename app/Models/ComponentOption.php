<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ComponentOption extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'price_adjustment' => 'integer',
        'max_qty'          => 'integer',
        'is_active'        => 'boolean',
    ];

    public function group()
    {
        return $this->belongsTo(ComponentGroup::class, 'component_group_id');
    }

    public function menu()
    {
        return $this->belongsTo(Menu::class);
    }
}
