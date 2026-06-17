<?php

namespace App\Http\Controllers\Api;

use App\Models\FactInventoryMovement;

class FactInventoryMovementController extends BaseCrudController
{
    protected string $model = FactInventoryMovement::class;

    protected array $with = [
        'product',
        'supplier',
        'warehouse',
    ];
}