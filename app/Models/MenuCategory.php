<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MenuCategory extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'is_active'  => 'boolean',
        'sort_order' => 'integer',
    ];

    public function parent()
    {
        return $this->belongsTo(MenuCategory::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(MenuCategory::class, 'parent_id')->orderBy('sort_order')->orderBy('name');
    }

    public function menus()
    {
        return $this->hasMany(Menu::class, 'menu_category_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
