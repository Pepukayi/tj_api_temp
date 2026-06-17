<?php

namespace App\Http\Controllers\Api;

use App\Models\FactPurchaseLine;

class FactPurchaseLineController extends BaseCrudController
{
    protected string $model = FactPurchaseLine::class;

    protected array $with = [
        'header',
        'product',
    ];
}