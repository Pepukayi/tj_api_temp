<?php

namespace App\Http\Controllers\Api;

use App\Models\FactPayment;

class FactPaymentController extends BaseCrudController
{
    protected string $model = FactPayment::class;

    protected array $with = [
        'customer',
        'warehouse',
        'paymentMethod',
    ];
}