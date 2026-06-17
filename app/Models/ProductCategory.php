<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductCategory extends Model
{
    // protected $fillable = [
    //     'category_code',
    //     'category_name',
    //     'parent_category_id',
    //     'is_active',
    //     'source_system',
    //     'source_category_key',
    // ];
    protected $fillable = [
        'category_code',
        'category_name',
        'parent_category_id',
        'is_active',
        'source_system',
        'source_category_key',
        'dwh_category_key',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'parent_category_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(ProductCategory::class, 'parent_category_id');
    }
}
