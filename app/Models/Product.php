<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Product extends Model
{
    use HasFactory;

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

        // Pricing tiers
        'price_b',
        'price_c',
        'price_d',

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

        // Pricing tiers
        'price_b' => 'decimal:2',
        'price_c' => 'decimal:2',
        'price_d' => 'decimal:2',

        'images' => 'array',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'category_id');
    }

    public function inventoryMovements(): HasMany
    {
        return $this->hasMany(FactInventoryMovement::class, 'product_id');
    }

    public function scopeWithOnHand(Builder $query): Builder
    {
        $movements = (new FactInventoryMovement)->getTable();

        return $query->select($query->getModel()->getTable().'.*')->selectSub(
            DB::table($movements)
                ->selectRaw('COALESCE(SUM(COALESCE(quantity_in, 0) - COALESCE(quantity_out, 0)), 0)')
                ->whereRaw('product_id = products.id'),
            'on_hand'
        );
    }

    public function getStockAttribute(): float
    {
        if (array_key_exists('on_hand', $this->attributes) && $this->attributes['on_hand'] !== null) {
            return round((float) $this->attributes['on_hand'], 4);
        }

        $total = $this->inventoryMovements()->sum(DB::raw('COALESCE(quantity_in, 0) - COALESCE(quantity_out, 0)'));

        return round((float) $total, 4);
    }

    /**
     * Get the correct selling price for a customer pricing tier.
     */
    public function priceForTier(string $tier): float
    {
        return match (strtoupper($tier)) {
            'B' => (float) ($this->price_b ?? $this->list_price),

            'C' => (float) (
                $this->price_c
                ?? $this->price_b
                ?? $this->list_price
            ),

            'D' => (float) (
                $this->price_d
                ?? $this->price_c
                ?? $this->price_b
                ?? $this->list_price
            ),

            default => (float) (
                $this->price_b
                ?? $this->list_price
            ),
        };
    }
}