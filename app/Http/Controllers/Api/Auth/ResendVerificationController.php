<?php

namespace App\Http\Controllers\Api\Auth;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Log;

class ResendVerificationController extends Controller
{
    public function __invoke(Request $request)
    {
        Log::debug(__METHOD__ . ' - resending verification notification', ['user_id' => $request->user()->id]);
        $request->user()->sendEmailVerificationNotification();

        Log::debug(__METHOD__ . ' - verification notification sent', ['user_id' => $request->user()->id]);
        return response()->json([
            'message' => 'Verification email sent'
        ]);
    }
}
