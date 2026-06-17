<?php

namespace App\Http\Controllers\Api;

use App\Models\FactSalesHeader;

class FactSalesHeaderController extends BaseCrudController
{
    protected string $model = FactSalesHeader::class;

    protected array $with = [
        'lines.product',
        'customer',
        'warehouse',
        'area',
        'salesRep',
    ];
}