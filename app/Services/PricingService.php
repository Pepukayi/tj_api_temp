<?php

namespace App\Services;

use App\Models\Product;
use App\Models\DimCustomer;
use InvalidArgumentException;

class PricingService
{
    /**
     * Get the current system price for a new transaction.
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

        if ($price < 0) {
            throw new InvalidArgumentException(
                "Product does not have a valid price for pricing tier {$tier}."
            );
        }

        return [
            'tier' => $tier,
            'price' => $price,
        ];
    }

    /**
     * Copy an already agreed transaction price into
     * another downstream document.
     *
     * Future use:
     * Quote -> Sales Order
     * Sales Order -> Invoice
     *
     * This method deliberately does NOT look up
     * the current product price.
     */
    public function inheritTransactionPrice(
        object $sourceLine
    ): array {
        /*
        |--------------------------------------------------------------------------
        | Check Pricing Snapshot Exists
        |--------------------------------------------------------------------------
        */

        if (
            empty($sourceLine->pricing_tier) ||
            $sourceLine->system_unit_price === null ||
            $sourceLine->unit_price === null
        ) {
            throw new InvalidArgumentException(
                'Source transaction does not contain a valid pricing snapshot.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Normalize Pricing Tier
        |--------------------------------------------------------------------------
        */

        $tier = strtoupper(
            trim((string) $sourceLine->pricing_tier)
        );

        /*
        |--------------------------------------------------------------------------
        | Validate Pricing Tier
        |--------------------------------------------------------------------------
        */

        if (!in_array($tier, ['B', 'C', 'D'], true)) {
            throw new InvalidArgumentException(
                'Source transaction contains an invalid pricing tier.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Return Original Transaction Pricing
        |--------------------------------------------------------------------------
        */

        return [
            'pricing_tier' =>
                $tier,

            'system_unit_price' =>
                (float) $sourceLine->system_unit_price,

            'unit_price' =>
                (float) $sourceLine->unit_price,

            'price_overridden' =>
                (bool) $sourceLine->price_overridden,

            'price_override_reason' =>
                $sourceLine->price_override_reason ?? null,
        ];
    }
}