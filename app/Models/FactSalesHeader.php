<?php

namespace App\Http\Controllers\Api;

use App\Models\FactSalesLine;
use App\Models\FactSalesHeader;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class FactSalesLineController extends BaseCrudController
{
    protected string $model = FactSalesLine::class;

    protected array $with = [
        'header',
        'product',
    ];

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'sales_header_id' => [
                'required',
                'integer',
            ],

            'product_id' => [
                'required',
                'integer',
            ],

            'quantity' => [
                'required',
                'numeric',
                'gt:0',
            ],

            // Unit price must always come from backend pricing logic
            'unit_price' => [
                'prohibited',
            ],
        ]);

        /*
        |--------------------------------------------------------------------------
        | Get Sales Header and Customer
        |--------------------------------------------------------------------------
        */

        $salesHeader = FactSalesHeader::with('customer')
            ->findOrFail($validated['sales_header_id']);

        $customer = $salesHeader->customer;

        if (!$customer) {
            return response()->json([
                'message' => 'No customer is linked to this sales header.',
                'sales_header_id' => $salesHeader->id,
            ], 422);
        }

        /*
        |--------------------------------------------------------------------------
        | Validate Pricing Tier
        |--------------------------------------------------------------------------
        */

        $pricingTier = strtoupper(
            trim((string) $customer->pricing_tier)
        );

        if (!in_array($pricingTier, ['B', 'C', 'D'], true)) {
            return response()->json([
                'message' => 'Customer does not have a valid pricing tier.',
                'customer_id' => $customer->id,
                'pricing_tier' => $customer->pricing_tier,
            ], 422);
        }

        /*
        |--------------------------------------------------------------------------
        | Get Product
        |--------------------------------------------------------------------------
        */

        $product = Product::findOrFail(
            $validated['product_id']
        );

        /*
        |--------------------------------------------------------------------------
        | Determine Backend Price
        |--------------------------------------------------------------------------
        */

        $unitPrice = $product->priceForTier(
            $pricingTier
        );

        if ($unitPrice <= 0) {
            return response()->json([
                'message' => 'No valid price is configured for this product and pricing tier.',
                'product_id' => $product->id,
                'pricing_tier' => $pricingTier,
            ], 422);
        }

        /*
        |--------------------------------------------------------------------------
        | Calculate Line Amount
        |--------------------------------------------------------------------------
        */

        $quantity = (float) $validated['quantity'];

        $lineAmount = round(
            $quantity * $unitPrice,
            2
        );

        /*
        |--------------------------------------------------------------------------
        | Create Sales Line
        |--------------------------------------------------------------------------
        */

        $salesLine = FactSalesLine::create([
            'sales_header_id' => $salesHeader->id,
            'product_id' => $product->id,
            'quantity' => $quantity,

            // Snapshot of customer pricing
            'pricing_tier' => $pricingTier,
            'system_unit_price' => $unitPrice,

            // Final transaction price
            'unit_price' => $unitPrice,

            'line_amount' => $lineAmount,

            // Standard sale
            'price_overridden' => false,
        ]);

        $salesLine->load([
            'header',
            'product',
        ]);

        return response()->json(
            $salesLine,
            201
        );
    }
}