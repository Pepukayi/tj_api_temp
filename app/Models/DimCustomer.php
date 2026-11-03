<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DimCustomer extends Model
{
    protected $table = 'tj_api.dim_customer';

    public const TIER_WALK_IN = 'B';
    public const TIER_INSTALLER = 'C';
    public const TIER_DISTRIBUTOR = 'D';

    protected $fillable = [
        'customer_code',
        'customer_name',
        'address_line_1',
        'address_line_2',
        'city',
        'region',
        'postal_code',
        'phone',
        'email',
        'area_code',
        'sales_rep_code',
        'customer_category_code',
        'dwh_customer_key',
        'source_system',
        'source_customer_key',
        'is_active',
        'pricing_tier',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    /*
    |--------------------------------------------------------------------------
    | Credit Management Relationships
    |--------------------------------------------------------------------------
    */

    public function creditAccount(): HasOne
    {
        return $this->hasOne(
            CustomerCreditAccount::class,
            'customer_id'
        );
    }

    public function creditApplications(): HasMany
    {
        return $this->hasMany(
            CreditApplication::class,
            'customer_id'
        );
    }

    public function tradeDiscounts(): HasMany
    {
        return $this->hasMany(
            TradeDiscount::class,
            'customer_id'
        );
    }
}