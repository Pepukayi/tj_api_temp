<?php

namespace App\Http\Controllers\Api;

use App\Models\DimCustomer;
use App\Models\FactSalesHeader;
use App\Models\FactSalesLine;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FactSalesLineController extends BaseCrudController
{
    protected string $model = FactSalesLine::class;

    protected array $with = [
        'header',
        'product',
    ];

    /**
     * Store a new sales line.
     *
     * Pricing is calculated on the backend from the customer's pricing tier.
     * Client-supplied unit_price is deliberately ignored.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'sales_line_code'       => ['nullable', 'string', 'max:255'],
            'invoice_code'          => ['nullable', 'string', 'max:255'],
            'sales_header_id'       => ['required', 'integer'],
            'invoice_line_number'   => ['required', 'integer'],
            'product_id'            => ['required', 'integer'],
            'invoice_date'          => ['nullable', 'date'],
            'quantity'              => ['required', 'numeric', 'gt:0'],
            'discount_amount'       => ['nullable', 'numeric', 'min:0'],
            'tax_amount'            => ['nullable', 'numeric', 'min:0'],
            'cost_amount'           => ['nullable', 'numeric'],
            'dwh_sales_line_key'    => ['nullable'],
            'source_system'         => ['nullable', 'string', 'max:255'],
            'source_sales_line_key' => ['nullable', 'string', 'max:255'],
        ]);

        $salesHeader = FactSalesHeader::findOrFail(
            $validated['sales_header_id']
        );

        $customer = DimCustomer::findOrFail(
            $salesHeader->customer_id
        );

        $product = Product::findOrFail(
            $validated['product_id']
        );

        if (empty($customer->pricing_tier)) {
            throw ValidationException::withMessages([
                'pricing_tier' => [
                    'The customer does not have a pricing tier assigned.',
                ],
            ]);
        }

        // Price is always calculated by the backend.
        $unitPrice = $product->priceForTier(
            $customer->pricing_tier
        );

        if ($unitPrice === null) {
            throw ValidationException::withMessages([
                'unit_price' => [
                    "No price is configured for pricing tier {$customer->pricing_tier}.",
                ],
            ]);
        }

        $quantity = (float) $validated['quantity'];
        $discountAmount = (float) ($validated['discount_amount'] ?? 0);
        $taxAmount = (float) ($validated['tax_amount'] ?? 0);

        $lineAmount = ($quantity * (float) $unitPrice)
            - $discountAmount
            + $taxAmount;

        $costAmount = isset($validated['cost_amount'])
            ? (float) $validated['cost_amount']
            : 0;

        $profitAmount = $lineAmount - $costAmount;

        $line = DB::transaction(function () use (
            $validated,
            $customer,
            $unitPrice,
            $lineAmount,
            $profitAmount
        ) {
            return FactSalesLine::create([
                'sales_line_code'       => $validated['sales_line_code'] ?? null,
                'invoice_code'          => $validated['invoice_code'] ?? null,
                'sales_header_id'       => $validated['sales_header_id'],
                'invoice_line_number'   => $validated['invoice_line_number'],
                'product_id'            => $validated['product_id'],
                'invoice_date'          => $validated['invoice_date'] ?? null,
                'quantity'              => $validated['quantity'],

                // Backend-controlled pricing
                'unit_price'            => $unitPrice,
                'system_unit_price'     => $unitPrice,
                'pricing_tier'          => $customer->pricing_tier,
                'price_overridden'      => false,

                'discount_amount'       => $validated['discount_amount'] ?? 0,
                'tax_amount'            => $validated['tax_amount'] ?? 0,
                'line_amount'           => $lineAmount,
                'cost_amount'           => $validated['cost_amount'] ?? 0,
                'profit_amount'         => $profitAmount,

                'dwh_sales_line_key'    => $validated['dwh_sales_line_key'] ?? null,
                'source_system'         => $validated['source_system'] ?? null,
                'source_sales_line_key' => $validated['source_sales_line_key'] ?? null,
            ]);
        });

        $line->load($this->with);

        return response()->json([
            'message' => 'Sales line created successfully.',
            'data' => $line,
        ], 201);
    }
}