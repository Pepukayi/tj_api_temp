<?php

namespace App\Http\Controllers\Api;

use App\Models\CreditApplication;
use App\Services\CreditManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class CreditApplicationController extends BaseCrudController
{
    protected string $model = CreditApplication::class;

    protected array $with = [
        'customer',
        'paymentTerm',
        'approvals.approver',
    ];

    /**
     * Create a new credit application.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'customer_id' => [
                'required',
                'integer',
                'exists:tj_api.dim_customer,id',
            ],

            'application_type' => [
                'required',
                Rule::in([
                    CreditApplication::TYPE_NEW_CREDIT,
                    CreditApplication::TYPE_LIMIT_CHANGE,
                    CreditApplication::TYPE_TERMS_CHANGE,
                    CreditApplication::TYPE_REACTIVATION,
                ]),
            ],

            'account_type' => [
                'required',
                Rule::in([
                    CreditApplication::ACCOUNT_COD,
                    CreditApplication::ACCOUNT_CREDIT,
                ]),
            ],

            'requested_credit_limit' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'requested_payment_term_id' => [
                'nullable',
                'integer',
                'exists:tj_api.payment_term,id',
            ],

            'credit_guarantee_reference' => [
                'nullable',
                'string',
                'max:100',
            ],

            'credit_guarantee_amount' => [
                'nullable',
                'numeric',
                'min:0',
            ],

            'credit_guarantee_expiry_date' => [
                'nullable',
                'date',
            ],

            'credit_guarantee_status' => [
                'nullable',
                Rule::in([
                    'NOT_REQUIRED',
                    'PENDING',
                    'RECEIVED',
                    'VERIFIED',
                    'EXPIRED',
                ]),
            ],

            'notes' => [
                'nullable',
                'string',
                'max:5000',
            ],
        ]);

        /*
        |--------------------------------------------------------------------------
        | COD Business Rules
        |--------------------------------------------------------------------------
        |
        | COD:
        | - Credit limit must always be R1
        | - No credit guarantee required
        | - Payment terms are not required
        |
        */

        if (
            $validated['account_type']
            === CreditApplication::ACCOUNT_COD
        ) {
            $validated['requested_credit_limit'] = 1;

            $validated['requested_payment_term_id'] = null;

            $validated['credit_guarantee_reference'] = null;

            $validated['credit_guarantee_amount'] = null;

            $validated['credit_guarantee_expiry_date'] = null;

            $validated['credit_guarantee_status'] =
                'NOT_REQUIRED';
        }

        /*
        |--------------------------------------------------------------------------
        | CREDIT Business Rules
        |--------------------------------------------------------------------------
        */

        if (
            $validated['account_type']
            === CreditApplication::ACCOUNT_CREDIT
        ) {
            if (
                empty(
                    $validated['requested_credit_limit']
                )
                ||
                (float)
                    $validated['requested_credit_limit'] <= 0
            ) {
                return response()->json([
                    'message' =>
                        'A credit limit greater than zero is required for credit customers.',

                    'errors' => [
                        'requested_credit_limit' => [
                            'A credit limit greater than zero is required for credit customers.',
                        ],
                    ],
                ], 422);
            }

            if (
                empty(
                    $validated['requested_payment_term_id']
                )
            ) {
                return response()->json([
                    'message' =>
                        'Payment terms are mandatory for credit customers.',

                    'errors' => [
                        'requested_payment_term_id' => [
                            'Payment terms are mandatory for credit customers.',
                        ],
                    ],
                ], 422);
            }

            /*
            |--------------------------------------------------------------------------
            | Default Credit Guarantee Status
            |--------------------------------------------------------------------------
            */

            if (
                empty(
                    $validated['credit_guarantee_status']
                )
            ) {
                $validated['credit_guarantee_status'] =
                    'PENDING';
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Generate Application Code
        |--------------------------------------------------------------------------
        |
        | Example:
        | CA-20260927-01HZX9AB
        |
        */

        $applicationCode =
            'CA-'
            . now()->format('Ymd')
            . '-'
            . strtoupper(
                substr(
                    (string) Str::ulid(),
                    -8
                )
            );

        /*
        |--------------------------------------------------------------------------
        | Create Application
        |--------------------------------------------------------------------------
        */

        $application = CreditApplication::create([
            ...$validated,

            'application_code' =>
                $applicationCode,

            'status' =>
                CreditApplication::STATUS_DRAFT,

            'created_by' =>
                $request->user()->id,
        ]);

        return response()->json([
            'message' =>
                'Credit application created successfully.',

            'data' =>
                $application->load(
                    $this->with
                ),
        ], 201);
    }

    /**
     * Submit a draft application.
     */
    public function submit(
        Request $request,
        CreditApplication $creditApplication,
        CreditManagementService $service
    ): JsonResponse {
        $application =
            $service->submitApplication(
                $creditApplication,
                $request->user()
            );

        return response()->json([
            'message' =>
                $creditApplication->account_type
                    === CreditApplication::ACCOUNT_COD
                        ? 'COD application activated successfully.'
                        : 'Credit application submitted successfully.',

            'data' =>
                $application,
        ]);
    }
}