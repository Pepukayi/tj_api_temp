<?php

namespace App\Http\Controllers\Api\Auth;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Log;

class LogoutController extends Controller
{
    public function __invoke(Request $request)
    {
        Log::debug(__METHOD__ . ' - logout started', ['user_id' => $request->user()->id]);
        $request->user()->currentAccessToken()->delete();

        Log::debug(__METHOD__ . ' - logout completed', ['user_id' => $request->user()->id]);
        return response()->json(['message' => 'Logged out']);
    }
}
