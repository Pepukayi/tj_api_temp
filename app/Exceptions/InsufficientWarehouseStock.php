<?php

namespace App\Exceptions;

use App\Models\Product;
use RuntimeException;

class InsufficientWarehouseStock extends RuntimeException
{
    public function __construct(public Product $product, public float $available)
    {
        $shown = rtrim(rtrim(number_format($available, 4, '.', ''), '0'), '.');

        parent::__construct("{$product->product_code} only has ".($shown === '' ? '0' : $shown).' available at the source warehouse.');
    }
}
