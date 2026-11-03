<?php

namespace App\Http\Controllers\Api;

use App\Models\CustomerCreditAccount;
use App\Models\DimCustomer;
use App\Services\CreditManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerCreditAccountController extends BaseCrudController
{
    protected string $model = CustomerCreditAccount::class;

    protected array $with = [
        'customer',
        'paymentTerm',
        'approvedApplication',
        'limitHistory',
    ];

    /**
     * Return the current credit account for a customer.
     */
    public function customerCredit(
        int $customerId
    ): JsonResponse {
        $customer = DimCustomer::findOrFail(
            $customerId
        );

        $account = CustomerCreditAccount::with(
            $this->with
        )
            ->where(
                'customer_id',
                $customer->id
            )
            ->first();

        if (!$account) {
            return response()->json([
                'message' =>
                    'Customer does not have a credit account.',
            ], 404);
        }

        return response()->json([
            'data' => $account,
        ]);
    }

    /**
     * Check whether the customer can trade for a given amount.
     */
    public function checkTrade(
        Request $request,
        int $customerId,
        CreditManagementService $service
    ): JsonResponse {
        $validated = $request->validate([
            'amount' => [
                'required',
                'numeric',
                'gt:0',
            ],
        ]);

        $customer = DimCustomer::findOrFail(
            $customerId
        );

        $result = $service->canCustomerTrade(
            $customer,
            (float) $validated['amount']
        );

        return response()->json([
            'data' => $result,
        ]);
    }
}