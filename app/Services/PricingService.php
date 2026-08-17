<?php

namespace App\Services;

use App\Models\DimCustomer;
use App\Models\Product;
use InvalidArgumentException;

class PricingService
{
    /**
     * Determine the correct system selling price for
     * a product/customer combination.
     */
    public function getProductPrice(
        Product $product,
        DimCustomer $customer
    ): array {
        $tier = strtoupper(
            trim((string) $customer->pricing_tier)
        );

        if (!in_array($tier, ['B', 'C', 'D'], true)) {
            throw new InvalidArgumentException(
                'Customer does not have a valid pricing tier.'
            );
        }

        $price = $product->priceForTier($tier);

        if ($price <= 0) {
            throw new InvalidArgumentException(
                "Product does not have a valid price for pricing tier {$tier}."
            );
        }

        return [
            'tier' => $tier,
            'price' => $price,
        ];
    }
}