<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PackageTemplateItem extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'is_required'   => 'boolean',
        'allow_replace' => 'boolean',
        'sort_order'    => 'integer',
    ];

    public function template()
    {
        return $this->belongsTo(PackageTemplate::class, 'package_template_id');
    }

    public function group()
    {
        return $this->belongsTo(ComponentGroup::class, 'component_group_id');
    }

    public function defaultMenu()
    {
        return $this->belongsTo(Menu::class, 'default_menu_id');
    }
}
