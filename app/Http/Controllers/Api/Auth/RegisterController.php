<?php

namespace App\Http\Controllers\Api\Auth;

use App\Models\User;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class RegisterController extends Controller
{
    public function __invoke(Request $request)
    {
        Log::debug(__METHOD__ . ' - registration attempt started');
        $request->validate([
            'name' => 'required',
            'email' => 'required|email|unique:users',
            'password' => 'required|min:6'
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        $user->sendEmailVerificationNotification();

        $token = $user->createToken('spa')->plainTextToken;

        Log::debug(__METHOD__ . ' - registration completed', ['user_id' => $user->id]);
        return response()->json([
            'user' => $user,
            'token' => $token,
            'message' => 'Registered. Please verify your email.'
        ], 201);
    }
}
