<?php

namespace App\Http\Controllers\Api;

use App\Models\FactSalesLine;
use App\Models\FactSalesHeader;
use App\Models\Product;
use App\Services\PricingService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use InvalidArgumentException;

class FactSalesLineController extends BaseCrudController
{
    protected string $model = FactSalesLine::class;

    protected array $with = [
        'header',
        'product',
    ];

    public function store(
        Request $request,
        PricingService $pricingService
    ): JsonResponse {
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

            // Normal users cannot supply a selling price
            'unit_price' => [
                'prohibited',
            ],

            'system_unit_price' => [
                'prohibited',
            ],

            'pricing_tier' => [
                'prohibited',
            ],

            'price_overridden' => [
                'prohibited',
            ],
        ]);

        /*
        |--------------------------------------------------------------------------
        | Sales Header
        |--------------------------------------------------------------------------
        */

        $salesHeader = FactSalesHeader::with('customer')
            ->findOrFail($validated['sales_header_id']);

        /*
        |--------------------------------------------------------------------------
        | Customer
        |--------------------------------------------------------------------------
        */

        $customer = $salesHeader->customer;

        if (!$customer) {
            return response()->json([
                'message' => 'No customer is linked to this sales header.',
                'sales_header_id' => $salesHeader->id,
            ], 422);
        }

        /*
        |--------------------------------------------------------------------------
        | Product
        |--------------------------------------------------------------------------
        */

        $product = Product::findOrFail(
            $validated['product_id']
        );

        /*
        |--------------------------------------------------------------------------
        | Backend pricing
        |--------------------------------------------------------------------------
        */

        try {
            $pricing = $pricingService->getProductPrice(
                $product,
                $customer
            );
        } catch (InvalidArgumentException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 422);
        }

        $pricingTier = $pricing['tier'];
        $systemPrice = (float) $pricing['price'];

        /*
        |--------------------------------------------------------------------------
        | Amounts
        |--------------------------------------------------------------------------
        */

        $quantity = (float) $validated['quantity'];

        $lineAmount = round(
            $quantity * $systemPrice,
            4
        );

        /*
        |--------------------------------------------------------------------------
        | Transaction snapshot
        |--------------------------------------------------------------------------
        */

        $salesLine = FactSalesLine::create([
            'sales_header_id' => $salesHeader->id,
            'product_id' => $product->id,
            'quantity' => $quantity,

            // Snapshot at transaction date
            'pricing_tier' => $pricingTier,
            'system_unit_price' => $systemPrice,

            // Actual price is initially the same
            'unit_price' => $systemPrice,

            'price_overridden' => false,

            'line_amount' => $lineAmount,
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