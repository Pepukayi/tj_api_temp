<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class VerifyEmailController extends Controller
{
    public function __invoke(Request $request, $id, $hash)
    {
        if (! $request->hasValidSignature()) {
            Log::warning(__METHOD__ . ' - rejected invalid or expired verification signature', ['user_id' => $id]);
            abort(403, 'Invalid or expired verification link.');
        }

        $user = User::findOrFail($id);

        if (! hash_equals((string) $hash, sha1($user->getEmailForVerification()))) {
            Log::warning(__METHOD__ . ' - rejected invalid verification hash', ['user_id' => $user->id]);
            abort(403, 'Invalid verification link.');
        }

        if (! $user->hasVerifiedEmail()) {
            Log::debug(__METHOD__ . ' - verifying user email', ['user_id' => $user->id]);
            $user->markEmailAsVerified();
            event(new Verified($user));
            Log::debug(__METHOD__ . ' - user email verified', ['user_id' => $user->id]);
        } else {
            Log::debug(__METHOD__ . ' - email was already verified', ['user_id' => $user->id]);
        }

        return redirect()->away('https://trojan-ui.vercel.app/');
    }
}
