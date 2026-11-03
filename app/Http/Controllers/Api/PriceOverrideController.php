<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FactSalesLine;
use App\Models\PriceOverrideRequest;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PriceOverrideController extends Controller
{
    /**
     * Request a price override.
     */
    public function store(
        Request $request,
        int $salesLineId
    ): JsonResponse {
        Log::debug(__METHOD__ . ' - requesting price override', ['sales_line_id' => $salesLineId, 'user_id' => $request->user()->id]);
        $validated = $request->validate([
            'unit_price' => [
                'required',
                'numeric',
                'gt:0',
            ],

            'reason' => [
                'required',
                'string',
                'max:1000',
            ],
        ]);

        $salesLine = FactSalesLine::findOrFail(
            $salesLineId
        );

        /*
        |--------------------------------------------------------------------------
        | Prevent multiple pending requests
        |--------------------------------------------------------------------------
        */

        $pendingExists = PriceOverrideRequest::where(
            'sales_line_id',
            $salesLine->id
        )
            ->where('status', 'PENDING')
            ->exists();

        if ($pendingExists) {
            Log::warning(__METHOD__ . ' - duplicate pending price override rejected', ['sales_line_id' => $salesLine->id, 'user_id' => $request->user()->id]);
            return response()->json([
                'message' =>
                'A pending price override already exists for this sales line.',
            ], 422);
        }

        /*
        |--------------------------------------------------------------------------
        | Create request - do NOT change sale yet
        |--------------------------------------------------------------------------
        */

        $override = PriceOverrideRequest::create([
            'sales_line_id' => $salesLine->id,
            'requested_price' =>
            $validated['unit_price'],

            'reason' =>
            $validated['reason'],

            'requested_by' =>
            $request->user()->id,

            'requested_at' =>
            now(),

            'status' =>
            'PENDING',
        ]);

        Log::debug(__METHOD__ . ' - price override requested', ['override_id' => $override->id, 'sales_line_id' => $salesLine->id, 'user_id' => $request->user()->id]);
        return response()->json([
            'message' =>
            'Price override submitted for approval.',

            'data' =>
            $override,
        ], 201);
    }

    /**
     * Approve override.
     */
    public function approve(
        Request $request,
        int $id
    ): JsonResponse {
        Log::debug(__METHOD__ . ' - approving price override', ['override_id' => $id, 'user_id' => $request->user()->id]);
        /*
         * Manager/Admin permission check will go here.
         *
         * Do NOT expose this endpoint without authorization
         * once roles are implemented.
         */

        $result = DB::transaction(
            function () use ($id, $request) {

                $override =
                    PriceOverrideRequest::lockForUpdate()
                    ->findOrFail($id);

                if ($override->status !== 'PENDING') {
                    Log::warning(__METHOD__ . ' - non-pending override approval rejected', ['override_id' => $id, 'status' => $override->status]);
                    abort(
                        422,
                        'Price override request is not pending.'
                    );
                }

                $salesLine =
                    FactSalesLine::lockForUpdate()
                    ->findOrFail(
                        $override->sales_line_id
                    );

                /*
                |--------------------------------------------------------------------------
                | Change final transaction price
                |--------------------------------------------------------------------------
                */

                $salesLine->unit_price =
                    $override->requested_price;

                $salesLine->price_overridden = true;

                $salesLine->price_override_reason =
                    $override->reason;

                $salesLine->price_override_approved_by =
                    $request->user()->id;

                $salesLine->price_override_approved_at =
                    now();

                $salesLine->line_amount = round(
                    (float) $salesLine->quantity
                        * (float) $override->requested_price,
                    4
                );

                $salesLine->save();

                /*
                |--------------------------------------------------------------------------
                | Mark request approved
                |--------------------------------------------------------------------------
                */

                $override->status = 'APPROVED';

                $override->approved_by =
                    $request->user()->id;

                $override->approved_at =
                    now();

                $override->save();

                return [
                    'override' => $override,
                    'sales_line' => $salesLine,
                ];
            }
        );

        Log::debug(__METHOD__ . ' - approved price override', ['override_id' => $id, 'sales_line_id' => $result['sales_line']->id, 'user_id' => $request->user()->id]);
        return response()->json([
            'message' =>
            'Price override approved.',

            'data' =>
            $result,
        ]);
    }

    /**
     * Reject override.
     */
    public function reject(
        Request $request,
        int $id
    ): JsonResponse {
        Log::debug(__METHOD__ . ' - rejecting price override', ['override_id' => $id, 'user_id' => $request->user()->id]);
        $validated = $request->validate([
            'rejection_reason' => [
                'required',
                'string',
                'max:1000',
            ],
        ]);

        $override =
            PriceOverrideRequest::findOrFail($id);

        if ($override->status !== 'PENDING') {
            Log::warning(__METHOD__ . ' - non-pending override rejection rejected', ['override_id' => $id, 'status' => $override->status]);
            return response()->json([
                'message' =>
                'Price override request is not pending.',
            ], 422);
        }

        $override->status = 'REJECTED';

        $override->approved_by =
            $request->user()->id;

        $override->approved_at =
            now();

        $override->rejection_reason =
            $validated['rejection_reason'];

        $override->save();

        Log::debug(__METHOD__ . ' - rejected price override', ['override_id' => $id, 'user_id' => $request->user()->id]);

        /*
         * Sales line deliberately remains unchanged.
         */

        return response()->json([
            'message' =>
            'Price override rejected.',

            'data' =>
            $override,
        ]);
    }
}
