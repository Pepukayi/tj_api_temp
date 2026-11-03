<?php

namespace App\Http\Controllers\Api\Auth;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;

class LoginController extends Controller
{
    public function __invoke(Request $request)
    {
        Log::debug(__METHOD__ . ' - login attempt started');

        if (! Auth::attempt($request->only('email', 'password'))) {
            Log::warning(__METHOD__ . ' - login rejected for invalid credentials');
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        $user = $request->user();

        if (! $user->hasVerifiedEmail()) {
            Log::warning(__METHOD__ . ' - login rejected for unverified email', ['user_id' => $user->id]);
            return response()->json([
                'message' => 'Please verify your email first.'
            ], 403);
        }

        $token = $user->createToken('spa')->plainTextToken;

        Log::debug(__METHOD__ . ' - login succeeded', ['user_id' => $user->id]);
        return response()->json([
            'user' => $user,
            'token' => $token
        ]);
    }
}
