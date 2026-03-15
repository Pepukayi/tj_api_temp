<?php

namespace App\Http\Responses;

use Laravel\Fortify\Contracts\RegisterResponse as RegisterResponseContract;

class RegisterResponse implements RegisterResponseContract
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