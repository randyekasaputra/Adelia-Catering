<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ComponentGroup extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'is_required' => 'boolean',
        'is_active'   => 'boolean',
        'min_select'  => 'integer',
        'max_select'  => 'integer',
        'sort_order'  => 'integer',
    ];

    public function options()
    {
        return $this->hasMany(ComponentOption::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
