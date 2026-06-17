<?php

namespace App\Http\Controllers\Api;

use App\Models\FactSalesLine;

class FactSalesLineController extends BaseCrudController
{
    protected string $model = FactSalesLine::class;

    protected array $with = [
        'header',
        'product',
    ];
}