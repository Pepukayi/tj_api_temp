<?php

namespace App\Services;

use App\Models\CreditApplication;
use App\Models\CreditApproval;
use App\Models\CreditLimitHistory;
use App\Models\CustomerCreditAccount;
use App\Models\DimCustomer;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreditManagementService
{
    /**
     * Submit a credit application.
     *
     * Business rules:
     * - COD does not require approval.
     * - COD credit limit is always R1.
     * - CREDIT requires payment terms.
     * - CREDIT requires a requested credit limit.
     * - CREDIT must go through approval.
     */
    public function submitApplication(
        CreditApplication $application,
        User $user
    ): CreditApplication {
        if ($application->status !== CreditApplication::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'status' => [
                    'Only draft applications can be submitted.',
                ],
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | COD
        |--------------------------------------------------------------------------
        |
        | COD customers do not require credit approval.
        | Their credit limit is always forced to R1.
        |
        */

        if ($application->account_type === CreditApplication::ACCOUNT_COD) {
            return DB::transaction(function () use ($application, $user) {

                $application->update([
                    'requested_credit_limit' => 1,
                    'requested_payment_term_id' => null,
                    'credit_guarantee_status' => 'NOT_REQUIRED',
                    'status' => CreditApplication::STATUS_APPROVED,
                    'submitted_by' => $user->id,
                    'submitted_at' => now(),
                ]);

                $this->activateAccountFromApplication(
                    $application,
                    $user
                );

                return $application->fresh([
                    'customer',
                    'paymentTerm',
                    'approvals',
                ]);
            });
        }

        /*
        |--------------------------------------------------------------------------
        | CREDIT
        |--------------------------------------------------------------------------
        */

        if ($application->account_type === CreditApplication::ACCOUNT_CREDIT) {

            if (empty($application->requested_credit_limit)) {
                throw ValidationException::withMessages([
                    'requested_credit_limit' => [
                        'A credit limit is required for credit customers.',
                    ],
                ]);
            }

            if ((float) $application->requested_credit_limit <= 0) {
                throw ValidationException::withMessages([
                    'requested_credit_limit' => [
                        'The requested credit limit must be greater than zero.',
                    ],
                ]);
            }

            if (empty($application->requested_payment_term_id)) {
                throw ValidationException::withMessages([
                    'requested_payment_term_id' => [
                        'Payment terms are mandatory for credit customers.',
                    ],
                ]);
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Submit CREDIT application
        |--------------------------------------------------------------------------
        */

        return DB::transaction(function () use ($application, $user) {

            $application->update([
                'status' => CreditApplication::STATUS_SUBMITTED,
                'submitted_by' => $user->id,
                'submitted_at' => now(),
            ]);

            CreditApproval::create([
                'credit_application_id' => $application->id,
                'approval_level' => 1,
                'decision' => 'PENDING',
            ]);

            return $application->fresh([
                'customer',
                'paymentTerm',
                'approvals',
            ]);
        });
    }

    /**
     * Approve a CREDIT application.
     */
    public function approveApplication(
        CreditApplication $application,
        User $user,
        ?string $comments = null
    ): CreditApplication {
        /*
        |--------------------------------------------------------------------------
        | COD should never require approval
        |--------------------------------------------------------------------------
        */

        if ($application->account_type === CreditApplication::ACCOUNT_COD) {
            throw ValidationException::withMessages([
                'account_type' => [
                    'COD accounts do not require credit approval.',
                ],
            ]);
        }

        /*
        |--------------------------------------------------------------------------
        | Validate current application state
        |--------------------------------------------------------------------------
        */

        if (
            !in_array(
                $application->status,
                [
                    CreditApplication::STATUS_SUBMITTED,
                    CreditApplication::STATUS_UNDER_REVIEW,
                ],
                true
            )
        ) {
            throw ValidationException::withMessages([
                'status' => [
                    'This application cannot be approved in its current state.',
                ],
            ]);
        }

        return DB::transaction(function () use (
            $application,
            $user,
            $comments
        ) {

            /*
            |--------------------------------------------------------------------------
            | Update Approval Record
            |--------------------------------------------------------------------------
            */

            CreditApproval::updateOrCreate(
                [
                    'credit_application_id' => $application->id,
                    'approval_level' => 1,
                ],
                [
                    'approver_id' => $user->id,
                    'decision' => 'APPROVED',
                    'comments' => $comments,
                    'decision_at' => now(),
                ]
            );

            /*
            |--------------------------------------------------------------------------
            | Approve Application
            |--------------------------------------------------------------------------
            */

            $application->update([
                'status' => CreditApplication::STATUS_APPROVED,
            ]);

            /*
            |--------------------------------------------------------------------------
            | Activate / update customer credit account
            |--------------------------------------------------------------------------
            */

            $this->activateAccountFromApplication(
                $application,
                $user
            );

            return $application->fresh([
                'customer',
                'paymentTerm',
                'approvals.approver',
            ]);
        });
    }

    /**
     * Reject a CREDIT application.
     */
    public function rejectApplication(
        CreditApplication $application,
        User $user,
        string $comments
    ): CreditApplication {
        if ($application->account_type === CreditApplication::ACCOUNT_COD) {
            throw ValidationException::withMessages([
                'account_type' => [
                    'COD accounts do not require credit approval.',
                ],
            ]);
        }

        if (
            !in_array(
                $application->status,
                [
                    CreditApplication::STATUS_SUBMITTED,
                    CreditApplication::STATUS_UNDER_REVIEW,
                ],
                true
            )
        ) {
            throw ValidationException::withMessages([
                'status' => [
                    'This application cannot be rejected in its current state.',
                ],
            ]);
        }

        return DB::transaction(function () use (
            $application,
            $user,
            $comments
        ) {

            CreditApproval::updateOrCreate(
                [
                    'credit_application_id' => $application->id,
                    'approval_level' => 1,
                ],
                [
                    'approver_id' => $user->id,
                    'decision' => 'REJECTED',
                    'comments' => $comments,
                    'decision_at' => now(),
                ]
            );

            $application->update([
                'status' => CreditApplication::STATUS_REJECTED,
            ]);

            return $application->fresh([
                'customer',
                'paymentTerm',
                'approvals.approver',
            ]);
        });
    }

    /**
     * Create or update the customer's current credit account.
     */
    protected function activateAccountFromApplication(
        CreditApplication $application,
        User $user
    ): CustomerCreditAccount {
        $existingAccount = CustomerCreditAccount::where(
            'customer_id',
            $application->customer_id
        )->first();

        $oldLimit = $existingAccount
            ? (float) $existingAccount->credit_limit
            : null;

        /*
        |--------------------------------------------------------------------------
        | Determine Credit Limit
        |--------------------------------------------------------------------------
        */

        if ($application->account_type === CreditApplication::ACCOUNT_COD) {
            $creditLimit = 1;
        } else {
            $creditLimit = (float) $application->requested_credit_limit;
        }

        /*
        |--------------------------------------------------------------------------
        | Create / Update Credit Account
        |--------------------------------------------------------------------------
        */

        $account = CustomerCreditAccount::updateOrCreate(
            [
                'customer_id' => $application->customer_id,
            ],
            [
                'account_type' => $application->account_type,

                'credit_limit' => $creditLimit,

                /*
                 * Keep existing exposure when updating an existing account.
                 */
                'current_exposure' => $existingAccount
                    ? $existingAccount->current_exposure
                    : 0,

                /*
                 * Payment terms are mandatory for CREDIT.
                 * COD does not require payment terms.
                 */
                'payment_term_id' =>
                    $application->account_type === CreditApplication::ACCOUNT_CREDIT
                        ? $application->requested_payment_term_id
                        : null,

                'status' => CustomerCreditAccount::STATUS_ACTIVE,

                'approved_application_id' => $application->id,

                'activated_at' => $existingAccount?->activated_at ?? now(),
            ]
        );

        /*
        |--------------------------------------------------------------------------
        | Credit Limit Audit
        |--------------------------------------------------------------------------
        |
        | Only create history when:
        | - account is new, or
        | - limit actually changed.
        |
        */

        if (
            $oldLimit === null ||
            $oldLimit !== (float) $creditLimit
        ) {
            CreditLimitHistory::create([
                'credit_account_id' => $account->id,

                'old_limit' => $oldLimit,

                'new_limit' => $creditLimit,

                'credit_application_id' => $application->id,

                'changed_by' => $user->id,

                'reason' => $application->application_type,

                'effective_from' => now(),
            ]);
        }

        return $account->fresh([
            'customer',
            'paymentTerm',
            'approvedApplication',
            'limitHistory',
        ]);
    }

    /**
     * Check whether a customer can trade for a specified amount.
     */
    public function canCustomerTrade(
        DimCustomer $customer,
        float $transactionAmount
    ): array {
        if ($transactionAmount <= 0) {
            throw ValidationException::withMessages([
                'amount' => [
                    'Transaction amount must be greater than zero.',
                ],
            ]);
        }

        $account = $customer
            ->creditAccount()
            ->with('paymentTerm')
            ->first();

        /*
        |--------------------------------------------------------------------------
        | No account configured
        |--------------------------------------------------------------------------
        */

        if (!$account) {
            return [
                'allowed' => false,
                'reason' => 'CREDIT_ACCOUNT_NOT_CONFIGURED',
            ];
        }

        /*
        |--------------------------------------------------------------------------
        | Account not active
        |--------------------------------------------------------------------------
        */

        if ($account->status !== CustomerCreditAccount::STATUS_ACTIVE) {
            return [
                'allowed' => false,
                'reason' => 'CREDIT_ACCOUNT_NOT_ACTIVE',
                'account_status' => $account->status,
            ];
        }

        /*
        |--------------------------------------------------------------------------
        | COD
        |--------------------------------------------------------------------------
        |
        | COD is allowed to trade, but payment must be received immediately.
        |
        */

        if ($account->account_type === CustomerCreditAccount::TYPE_COD) {
            return [
                'allowed' => true,
                'account_type' => CustomerCreditAccount::TYPE_COD,
                'payment_required' => true,
                'credit_limit' => 1,
            ];
        }

        /*
        |--------------------------------------------------------------------------
        | CREDIT - Payment Terms Check
        |--------------------------------------------------------------------------
        */

        if (!$account->payment_term_id) {
            return [
                'allowed' => false,
                'reason' => 'PAYMENT_TERMS_NOT_CONFIGURED',
            ];
        }

        /*
        |--------------------------------------------------------------------------
        | CREDIT - Available Amount
        |--------------------------------------------------------------------------
        */

        $creditLimit =
            (float) $account->credit_limit;

        $currentExposure =
            (float) $account->current_exposure;

        $availableCredit =
            max(
                $creditLimit - $currentExposure,
                0
            );

        /*
        |--------------------------------------------------------------------------
        | Insufficient Credit
        |--------------------------------------------------------------------------
        */

        if ($transactionAmount > $availableCredit) {
            return [
                'allowed' => false,

                'reason' =>
                    'INSUFFICIENT_AVAILABLE_CREDIT',

                'account_type' =>
                    CustomerCreditAccount::TYPE_CREDIT,

                'credit_limit' =>
                    $creditLimit,

                'current_exposure' =>
                    $currentExposure,

                'available_credit' =>
                    $availableCredit,

                'transaction_amount' =>
                    $transactionAmount,

                'payment_terms' =>
                    $account->paymentTerm,
            ];
        }

        /*
        |--------------------------------------------------------------------------
        | Customer can trade
        |--------------------------------------------------------------------------
        */

        return [
            'allowed' => true,

            'account_type' =>
                CustomerCreditAccount::TYPE_CREDIT,

            'credit_limit' =>
                $creditLimit,

            'current_exposure' =>
                $currentExposure,

            'available_credit' =>
                $availableCredit,

            'transaction_amount' =>
                $transactionAmount,

            'remaining_credit_after_trade' =>
                max(
                    $availableCredit - $transactionAmount,
                    0
                ),

            'payment_terms' =>
                $account->paymentTerm,
        ];
    }
}