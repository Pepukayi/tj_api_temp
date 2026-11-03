<?php

namespace App\Http\Controllers\Api;

use App\Models\PaymentTerm;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PaymentTermController extends BaseCrudController
{
    protected string $model = PaymentTerm::class;

    /**
     * Create a new payment term.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'code' => [
                'required',
                'string',
                'max:50',
                'unique:tj_api.payment_term,code',
            ],

            'name' => [
                'required',
                'string',
                'max:100',
            ],

            'days' => [
                'required',
                'integer',
                'min:0',
            ],

            'description' => [
                'nullable',
                'string',
            ],

            'is_active' => [
                'sometimes',
                'boolean',
            ],
        ]);

        /*
        |--------------------------------------------------------------------------
        | Normalise Code
        |--------------------------------------------------------------------------
        |
        | Example:
        | net30 -> NET30
        |
        */

        $validated['code'] = strtoupper(
            trim($validated['code'])
        );

        /*
        |--------------------------------------------------------------------------
        | Default Active Status
        |--------------------------------------------------------------------------
        */

        $validated['is_active'] =
            $validated['is_active'] ?? true;

        $paymentTerm = PaymentTerm::create(
            $validated
        );

        return response()->json([
            'message' =>
                'Payment term created successfully.',

            'data' =>
                $paymentTerm,
        ], 201);
    }

    /**
     * Update an existing payment term.
     */
    public function update(
        Request $request,
        $id
    ): JsonResponse {
        $paymentTerm = PaymentTerm::findOrFail(
            $id
        );

        $validated = $request->validate([
            'code' => [
                'sometimes',
                'required',
                'string',
                'max:50',

                Rule::unique(
                    'tj_api.payment_term',
                    'code'
                )->ignore(
                    $paymentTerm->id
                ),
            ],

            'name' => [
                'sometimes',
                'required',
                'string',
                'max:100',
            ],

            'days' => [
                'sometimes',
                'required',
                'integer',
                'min:0',
            ],

            'description' => [
                'nullable',
                'string',
            ],

            'is_active' => [
                'sometimes',
                'boolean',
            ],
        ]);

        if (isset($validated['code'])) {
            $validated['code'] = strtoupper(
                trim($validated['code'])
            );
        }

        $paymentTerm->update(
            $validated
        );

        return response()->json([
            'message' =>
                'Payment term updated successfully.',

            'data' =>
                $paymentTerm->fresh(),
        ]);
    }
}