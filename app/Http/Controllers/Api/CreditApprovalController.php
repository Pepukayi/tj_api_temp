<?php

namespace App\Http\Controllers\Api;

use App\Enums\PermissionName;
use App\Http\Controllers\Controller;
use App\Models\CreditApplication;
use App\Services\CreditManagementService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CreditApprovalController extends Controller
{
    /**
     * Approve a submitted CREDIT application.
     */
    public function approve(
        Request $request,
        CreditApplication $creditApplication,
        CreditManagementService $service
    ): JsonResponse {
        /*
        |--------------------------------------------------------------------------
        | Permission Check
        |--------------------------------------------------------------------------
        */

        if (
            !$request->user()->can(
                PermissionName::CREDIT_APPLICATION_APPROVE->value
            )
        ) {
            return response()->json([
                'message' => 'Forbidden.',
            ], 403);
        }

        /*
        |--------------------------------------------------------------------------
        | Validate Request
        |--------------------------------------------------------------------------
        */

        $validated = $request->validate([
            'comments' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        /*
        |--------------------------------------------------------------------------
        | Approve Application
        |--------------------------------------------------------------------------
        */

        $application = $service->approveApplication(
            $creditApplication,
            $request->user(),
            $validated['comments'] ?? null
        );

        return response()->json([
            'message' =>
                'Credit application approved successfully.',

            'data' =>
                $application,
        ]);
    }

    /**
     * Reject a submitted CREDIT application.
     */
    public function reject(
        Request $request,
        CreditApplication $creditApplication,
        CreditManagementService $service
    ): JsonResponse {
        /*
        |--------------------------------------------------------------------------
        | Permission Check
        |--------------------------------------------------------------------------
        */

        if (
            !$request->user()->can(
                PermissionName::CREDIT_APPLICATION_REJECT->value
            )
        ) {
            return response()->json([
                'message' => 'Forbidden.',
            ], 403);
        }

        /*
        |--------------------------------------------------------------------------
        | Validate Request
        |--------------------------------------------------------------------------
        */

        $validated = $request->validate([
            'comments' => [
                'required',
                'string',
                'max:2000',
            ],
        ]);

        /*
        |--------------------------------------------------------------------------
        | Reject Application
        |--------------------------------------------------------------------------
        */

        $application = $service->rejectApplication(
            $creditApplication,
            $request->user(),
            $validated['comments']
        );

        return response()->json([
            'message' =>
                'Credit application rejected successfully.',

            'data' =>
                $application,
        ]);
    }
}