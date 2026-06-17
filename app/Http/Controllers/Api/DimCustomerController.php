<?php

namespace App\Http\Controllers\Api;

use App\Models\DimCustomer;

class DimCustomerController extends BaseCrudController
{
    protected string $model = DimCustomer::class;
}