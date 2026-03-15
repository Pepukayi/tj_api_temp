<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;

class LoginResponse implements LoginResponseContract
{
    public function toResponse($request)
    {
        $user = $request->user();

        return response()->json([
            'user' => $user,
            'token' => $user->createToken('postman')->plainTextToken, //TODO: To remove token when now integrating with frontend, but for now to test with Postman
        ]);
    }
}