<?php

namespace App\Http\Controllers\Api;

use App\Models\DimCustomer;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class DimCustomerController extends BaseCrudController
{
    protected string $model = DimCustomer::class;

    /**
     * Create a new customer.
     */
    public function store(Request $request): JsonResponse
    {
        /*
        |--------------------------------------------------------------------------
        | Normalize Pricing Tier Before Validation
        |--------------------------------------------------------------------------
        */

        if ($request->has('pricing_tier')) {
            $request->merge([
                'pricing_tier' => strtoupper(
                    trim((string) $request->pricing_tier)
                ),
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Validate Customer
        |--------------------------------------------------------------------------
        */

        $validated = $request->validate([
            'customer_code' => [
                'required',
                'string',
            ],

            'customer_name' => [
                'required',
                'string',
            ],

            'address_line_1' => [
                'nullable',
                'string',
            ],

            'address_line_2' => [
                'nullable',
                'string',
            ],

            'city' => [
                'nullable',
                'string',
            ],

            'region' => [
                'nullable',
                'string',
            ],

            'postal_code' => [
                'nullable',
                'string',
            ],

            'phone' => [
                'nullable',
                'string',
            ],

            'email' => [
                'nullable',
                'email',
            ],

            'area_code' => [
                'nullable',
                'string',
            ],

            'sales_rep_code' => [
                'nullable',
                'string',
            ],

            'customer_category_code' => [
                'nullable',
                'string',
            ],

            'dwh_customer_key' => [
                'nullable',
                'integer',
            ],

            'source_system' => [
                'nullable',
                'string',
            ],

            'source_customer_key' => [
                'nullable',
                'string',
            ],

            'is_active' => [
                'sometimes',
                'boolean',
            ],

            'pricing_tier' => [
                'required',
                'string',
                'in:B,C,D',
            ],
        ]);

        /*
        |--------------------------------------------------------------------------
        | Create Customer
        |--------------------------------------------------------------------------
        */

        $customer = DimCustomer::create(
            $validated
        );

        return response()->json(
            $customer,
            201
        );
    }

    /**
     * Update an existing customer.
     */
    public function update(
        Request $request,
        int $id
    ): JsonResponse {
        /*
        |--------------------------------------------------------------------------
        | Normalize Pricing Tier Before Validation
        |--------------------------------------------------------------------------
        */

        if ($request->has('pricing_tier')) {
            $request->merge([
                'pricing_tier' => strtoupper(
                    trim((string) $request->pricing_tier)
                ),
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Validate Customer
        |--------------------------------------------------------------------------
        */

        $validated = $request->validate([
            'customer_code' => [
                'sometimes',
                'required',
                'string',
            ],

            'customer_name' => [
                'sometimes',
                'required',
                'string',
            ],

            'address_line_1' => [
                'sometimes',
                'nullable',
                'string',
            ],

            'address_line_2' => [
                'sometimes',
                'nullable',
                'string',
            ],

            'city' => [
                'sometimes',
                'nullable',
                'string',
            ],

            'region' => [
                'sometimes',
                'nullable',
                'string',
            ],

            'postal_code' => [
                'sometimes',
                'nullable',
                'string',
            ],

            'phone' => [
                'sometimes',
                'nullable',
                'string',
            ],

            'email' => [
                'sometimes',
                'nullable',
                'email',
            ],

            'area_code' => [
                'sometimes',
                'nullable',
                'string',
            ],

            'sales_rep_code' => [
                'sometimes',
                'nullable',
                'string',
            ],

            'customer_category_code' => [
                'sometimes',
                'nullable',
                'string',
            ],

            'dwh_customer_key' => [
                'sometimes',
                'nullable',
                'integer',
            ],

            'source_system' => [
                'sometimes',
                'nullable',
                'string',
            ],

            'source_customer_key' => [
                'sometimes',
                'nullable',
                'string',
            ],

            'is_active' => [
                'sometimes',
                'boolean',
            ],

            'pricing_tier' => [
                'sometimes',
                'required',
                'string',
                'in:B,C,D',
            ],
        ]);

        /*
        |--------------------------------------------------------------------------
        | Find Customer
        |--------------------------------------------------------------------------
        */

        $customer = DimCustomer::findOrFail(
            $id
        );

        /*
        |--------------------------------------------------------------------------
        | Update Customer
        |--------------------------------------------------------------------------
        */

        $customer->update(
            $validated
        );

        return response()->json(
            $customer
        );
    }
}