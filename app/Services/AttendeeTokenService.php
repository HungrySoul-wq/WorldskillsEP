<?php

namespace App\Services;

use App\Models\Attendee;
use Illuminate\Http\Request;

class AttendeeTokenService
{
    public function findAttendee(Request $request): ?Attendee
    {
        $token = trim((string) $request->query('token', ''));

        if ($token === '') {
            $token = $request->bearerToken() ?? '';
        }

        if ($token === '') {
            return null;
        }

        return Attendee::where('login_token', $token)->first();
    }
}