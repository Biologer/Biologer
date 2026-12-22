<?php

namespace App\Http\Controllers\Api;

use App\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Password;

class ForgotPasswordController
{
    /**
     * Send a password reset link to the given email address.
     *
     * The Android app sends the email as a query parameter and
     * expects HTTP 400 when there is no account with the email.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function sendResetLink(): JsonResponse
    {
        request()->validate([
            'email' => ['required', 'email'],
        ]);

        $user = User::where('email', request('email'))->first();

        if (! $user) {
            return response()->json(
                ['message' => __('No account with this email.')],
                400
            );
        }

        $status = Password::broker()->sendResetLink(
            ['email' => $user->email]
        );

        if ($status !== Password::RESET_LINK_SENT) {
            return response()->json(
                ['message' => __($status)],
                500
            );
        }

        return response()->json(
            ['message' => __('We have emailed your password reset link.')],
            200
        );
    }
}
