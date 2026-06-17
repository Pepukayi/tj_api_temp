<?php

namespace App\Http\Controllers\Api;

use App\Models\DimPaymentMethod;

class DimPaymentMethodController extends BaseCrudController
{
    protected string $model = DimPaymentMethod::class;
}