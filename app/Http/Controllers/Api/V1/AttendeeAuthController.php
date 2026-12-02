<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\LoginRequest;
use App\Models\Attendee;
use App\Services\AttendeeTokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AttendeeAuthController extends Controller
{
    public function login(LoginRequest $request): JsonResponse
    {
        $attendee = Attendee::query()
            ->where('lastname', $request->validated('lastname'))
            ->where('registration_code', $request->validated('registration_code'))
            ->first();

        if (!$attendee) {
            return response()->json(['message' => 'Invalid login'], 401);
        }

        $token = md5((string) $attendee->username);

        $attendee->update(['login_token' => $token]);

        return response()->json([
            'firstname' => $attendee->firstname,
            'lastname' => $attendee->lastname,
            'username' => $attendee->username,
            'email' => $attendee->email,
            'token' => $token,
        ]);
    }

    public function logout(
        Request $request,
        AttendeeTokenService $attendeeTokens
    ): JsonResponse {
        $attendee = $attendeeTokens->findAttendee($request);

        if (!$attendee) {
            return response()->json(['message' => 'Invalid token'], 401);
        }

        $attendee->update(['login_token' => null]);

        return response()->json(['message' => 'Logout success']);
    }
}