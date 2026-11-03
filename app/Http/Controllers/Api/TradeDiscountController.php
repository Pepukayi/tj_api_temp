<?php

namespace App\Http\Controllers\Api;

use App\Models\TradeDiscount;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TradeDiscountController extends BaseCrudController
{
    protected string $model = TradeDiscount::class;

    protected array $with = [
        'customer',
    ];

    /**
     * Create a trade discount.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer_id' => [
                'required',
                'integer',
                'exists:tj_api.dim_customer,id',
            ],

            'discount_type' => [
                'required',
                Rule::in([
                    'PERCENTAGE',
                    'FIXED',
                ]),
            ],

            'discount_value' => [
                'required',
                'numeric',
                'min:0',
            ],

            'effective_from' => [
                'required',
                'date',
            ],

            'effective_to' => [
                'nullable',
                'date',
                'after_or_equal:effective_from',
            ],

            'is_active' => [
                'sometimes',
                'boolean',
            ],
        ]);

        /*
        |--------------------------------------------------------------------------
        | Percentage Discount Rule
        |--------------------------------------------------------------------------
        */

        if (
            $validated['discount_type'] === 'PERCENTAGE'
            &&
            (float) $validated['discount_value'] > 100
        ) {
            return response()->json([
                'message' =>
                    'Percentage discount cannot exceed 100%.',

                'errors' => [
                    'discount_value' => [
                        'Percentage discount cannot exceed 100%.',
                    ],
                ],
            ], 422);
        }

        /*
        |--------------------------------------------------------------------------
        | Default Active Status
        |--------------------------------------------------------------------------
        */

        $validated['is_active'] =
            $validated['is_active'] ?? true;

        /*
        |--------------------------------------------------------------------------
        | Create Discount
        |--------------------------------------------------------------------------
        */

        $discount = TradeDiscount::create([
            ...$validated,

            'approved_by' =>
                $request->user()->id,
        ]);

        return response()->json([
            'message' =>
                'Trade discount created successfully.',

            'data' =>
                $discount->load(
                    $this->with
                ),
        ], 201);
    }

    /**
     * Update an existing trade discount.
     */
    public function update(
        Request $request,
        $id
    ): JsonResponse {
        $discount = TradeDiscount::findOrFail(
            $id
        );

        $validated = $request->validate([
            'customer_id' => [
                'sometimes',
                'required',
                'integer',
                'exists:tj_api.dim_customer,id',
            ],

            'discount_type' => [
                'sometimes',
                'required',
                Rule::in([
                    'PERCENTAGE',
                    'FIXED',
                ]),
            ],

            'discount_value' => [
                'sometimes',
                'required',
                'numeric',
                'min:0',
            ],

            'effective_from' => [
                'sometimes',
                'required',
                'date',
            ],

            'effective_to' => [
                'nullable',
                'date',
            ],

            'is_active' => [
                'sometimes',
                'boolean',
            ],
        ]);

        /*
        |--------------------------------------------------------------------------
        | Work out final values after update
        |--------------------------------------------------------------------------
        */

        $discountType =
            $validated['discount_type']
            ?? $discount->discount_type;

        $discountValue =
            $validated['discount_value']
            ?? $discount->discount_value;

        $effectiveFrom =
            $validated['effective_from']
            ?? $discount->effective_from;

        $effectiveTo =
            array_key_exists(
                'effective_to',
                $validated
            )
                ? $validated['effective_to']
                : $discount->effective_to;

        /*
        |--------------------------------------------------------------------------
        | Percentage Validation
        |--------------------------------------------------------------------------
        */

        if (
            $discountType === 'PERCENTAGE'
            &&
            (float) $discountValue > 100
        ) {
            return response()->json([
                'message' =>
                    'Percentage discount cannot exceed 100%.',

                'errors' => [
                    'discount_value' => [
                        'Percentage discount cannot exceed 100%.',
                    ],
                ],
            ], 422);
        }

        /*
        |--------------------------------------------------------------------------
        | Effective Date Validation
        |--------------------------------------------------------------------------
        */

        if (
            $effectiveTo !== null
            &&
            $effectiveTo < $effectiveFrom
        ) {
            return response()->json([
                'message' =>
                    'Effective to date cannot be before effective from date.',

                'errors' => [
                    'effective_to' => [
                        'Effective to date cannot be before effective from date.',
                    ],
                ],
            ], 422);
        }

        /*
        |--------------------------------------------------------------------------
        | Update
        |--------------------------------------------------------------------------
        */

        $discount->update([
            ...$validated,

            'approved_by' =>
                $request->user()->id,
        ]);

        return response()->json([
            'message' =>
                'Trade discount updated successfully.',

            'data' =>
                $discount->fresh(
                    $this->with
                ),
        ]);
    }
}