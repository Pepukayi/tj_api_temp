<?php

namespace App\Http\Controllers\Api;

use App\Models\FactPurchaseHeader;

class FactPurchaseHeaderController extends BaseCrudController
{
    protected string $model = FactPurchaseHeader::class;

    protected array $with = [
        'lines.product',
        'supplier',
        'warehouse',
    ];
}