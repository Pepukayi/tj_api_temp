<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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
}