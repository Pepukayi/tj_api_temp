<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Product extends Model
{
    use HasFactory;

    // protected $fillable = [
    //     'product_code',
    //     'product_name',
    //     'barcode',
    //     'sku',
    //     'category_id',
    //     'brand',
    //     'unit_of_measure',
    //     'product_type',
    //     'is_serialized',
    //     'is_weighted',
    //     'tax_code',
    //     'tax_rate',
    //     'standard_cost',
    //     'list_price',
    //     'is_active',
    //     'source_system',
    //     'source_product_key',
    //     'images', 
    // ];
    protected $fillable = [
        'product_code',
        'product_name',
        'product_description',
        'barcode',
        'sku',
        'category_id',
        'brand',
        'unit_of_measure',
        'product_type',
        'is_serialized',
        'is_weighted',
        'tax_code',
        'tax_rate',
        'standard_cost',
        'list_price',
        'is_active',
        'source_system',
        'source_product_key',
        'dwh_product_key',
        'dwh_category_code',
        'images',
    ];

    protected $casts = [
        'is_serialized' => 'boolean',
        'is_weighted' => 'boolean',
        'is_active' => 'boolean',
        'tax_rate' => 'decimal:3',
        'standard_cost' => 'decimal:4',
        'list_price' => 'decimal:2',
        'images' => 'array',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'category_id');
    }
}
