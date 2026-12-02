<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\RegistrationRequest;
use App\Http\Resources\Api\V1\RegistrationResource;
use App\Models\Event;
use App\Models\Organizer;
use App\Models\Registration;
use App\Services\AttendeeTokenService;
use App\Services\RegistrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RegistrationController extends Controller
{
    public function store(
        RegistrationRequest $request,
        string $organizerSlug,
        string $eventSlug,
        AttendeeTokenService $attendeeTokens,
        RegistrationService $registrationService
    ): JsonResponse {
        $attendee = $attendeeTokens->findAttendee($request);

        if (!$attendee) {
            return response()->json(['message' => 'User not logged in'], 401);
        }

        $organizer = Organizer::query()->where('slug', $organizerSlug)->first();

        if (!$organizer) {
            return response()->json(['message' => 'Organizer not found'], 404);
        }

        $event = Event::query()
            ->where('organizer_id', $organizer->getKey())
            ->where('slug', $eventSlug)
            ->first();

        if (!$event) {
            return response()->json(['message' => 'Event not found'], 404);
        }

        $result = $registrationService->register(
            $attendee,
            $event,
            $request->validated()
        );

        return match ($result) {
            RegistrationService::UNAUTHENTICATED =>
                response()->json(['message' => 'User not logged in'], 401),

            RegistrationService::DUPLICATE =>
                response()->json(['message' => 'User already registered'], 401),

            RegistrationService::UNAVAILABLE =>
                response()->json(['message' => 'Ticket is no longer available'], 401),

            RegistrationService::INVALID_SESSIONS =>
                response()->json(['message' => 'Invalid session IDs'], 422),

            default =>
                response()->json(['message' => 'Registration successful'], 200),
        };
    }

    public function index(
        Request $request,
        AttendeeTokenService $attendeeTokens
    ): JsonResponse {
        $attendee = $attendeeTokens->findAttendee($request);

        if (!$attendee) {
            return response()->json(['message' => 'User not logged in'], 401);
        }

        $registrations = Registration::query()
            ->with(['ticket.event.organizer', 'sessions'])
            ->where('attendee_id', $attendee->getKey())
            ->orderBy('id')
            ->get();

        return response()->json([
            'registrations' => RegistrationResource::collection($registrations),
        ]);
    }
}