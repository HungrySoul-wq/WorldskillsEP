<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Attendee;
use App\Models\Channel;
use App\Models\ConferenceSession;
use App\Models\Event;
use App\Models\EventTicket;
use App\Models\Organizer;
use App\Models\Registration;
use App\Models\Room;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AttendeeApiController extends Controller
{
    public function events(): JsonResponse
    {
        $today = Carbon::today()->toDateString();

        $events = Event::with('organizer')
            ->where('date', '>=', $today)
            ->orderBy('date', 'asc')
            ->orderBy('id', 'asc')
            ->get()
            ->map(function (Event $event) {
                return [
                    'id' => (int) $event->id,
                    'name' => (string) $event->name,
                    'slug' => (string) $event->slug,
                    'date' => (string) $event->date,
                    'organizer' => optional($event->organizer)->slug ?? optional($event->organizer)->name,
                ];
            })
            ->values();

        return response()->json([
            'events' => $events,
        ], 200);
    }

    public function eventDetail(string $organizerSlug, string $eventSlug): JsonResponse
    {
        $organizer = Organizer::where('slug', $organizerSlug)->first();
        if (!$organizer) {
            return response()->json([
                'message' => 'Organizer not found',
            ], 404);
        }

        $event = Event::where('organizer_id', $organizer->id)
            ->where('slug', $eventSlug)
            ->first();

        if (!$event) {
            return response()->json([
                'message' => 'Event not found',
            ], 404);
        }

        $channels = Channel::where('event_id', $event->id)
            ->with(['rooms.sessions'])
            ->orderBy('id', 'asc')
            ->get()
            ->map(function (Channel $channel) {
                $rooms = $channel->rooms->sortBy('id')->values()->map(function (Room $room) {
                    $sessions = $room->sessions->sortBy('id')->values()->map(function (ConferenceSession $session) {
                        return [
                            'id' => (int) $session->id,
                            'title' => (string) $session->title,
                            'description' => $session->description !== null ? (string) $session->description : null,
                            'speaker' => (string) $session->speaker,
                            'start' => (string) $session->start,
                            'end' => (string) $session->end,
                            'type' => (string) $session->type,
                            'cost' => $session->cost !== null ? (float) $session->cost : null,
                        ];
                    });

                    return [
                        'id' => (int) $room->id,
                        'name' => (string) $room->name,
                        'sessions' => $sessions,
                    ];
                });

                return [
                    'id' => (int) $channel->id,
                    'name' => (string) $channel->name,
                    'rooms' => $rooms,
                ];
            })
            ->values();

        $tickets = EventTicket::where('event_id', $event->id)
            ->withCount('registrations')
            ->orderBy('id', 'asc')
            ->get()
            ->map(function (EventTicket $ticket) {
                $validity = $this->evaluateTicketValidity($ticket);

                return [
                    'id' => (int) $ticket->id,
                    'name' => (string) $ticket->name,
                    'description' => $validity['description'],
                    'cost' => $ticket->cost !== null ? (float) $ticket->cost : null,
                    'available' => $validity['available'],
                ];
            })
            ->values();

        return response()->json([
            'id' => (int) $event->id,
            'name' => (string) $event->name,
            'slug' => (string) $event->slug,
            'date' => (string) $event->date,
            'channels' => $channels,
            'tickets' => $tickets,
        ], 200);
    }

    public function login(Request $request): JsonResponse
    {
        $lastname = trim((string) $request->input('lastname', ''));
        $registrationCode = trim((string) $request->input('registration_code', ''));

        if ($lastname === '' || $registrationCode === '') {
            return response()->json([
                'message' => 'Invalid login',
            ], 401);
        }

        $attendee = Attendee::where('lastname', $lastname)
            ->where('registration_code', $registrationCode)
            ->first();

        if (!$attendee) {
            return response()->json([
                'message' => 'Invalid login',
            ], 401);
        }

        $token = md5((string) $attendee->username);
        $attendee->update([
            'login_token' => $token,
        ]);

        return response()->json([
            'firstname' => (string) $attendee->firstname,
            'lastname' => (string) $attendee->lastname,
            'username' => (string) $attendee->username,
            'email' => (string) $attendee->email,
            'token' => $token,
        ], 200);
    }

    public function logout(Request $request): JsonResponse
    {
        $token = trim((string) $request->query('token', ''));

        if ($token === '') {
            return response()->json([
                'message' => 'Invalid token',
            ], 401);
        }

        $attendee = Attendee::where('login_token', $token)->first();
        if (!$attendee) {
            return response()->json([
                'message' => 'Invalid token',
            ], 401);
        }

        $attendee->update([
            'login_token' => null,
        ]);

        return response()->json([
            'message' => 'Logout success',
        ], 200);
    }

    public function register(Request $request, string $organizerSlug, string $eventSlug): JsonResponse
    {
        $attendee = $this->findAttendeeByToken($request);
        if (!$attendee) {
            return response()->json([
                'message' => 'User not logged in',
            ], 401);
        }

        $organizer = Organizer::where('slug', $organizerSlug)->first();
        if (!$organizer) {
            return response()->json([
                'message' => 'Organizer not found',
            ], 404);
        }

        $event = Event::where('organizer_id', $organizer->id)
            ->where('slug', $eventSlug)
            ->first();

        if (!$event) {
            return response()->json([
                'message' => 'Event not found',
            ], 404);
        }

        $ticketId = (int) ($request->input('ticket_id') ?? $request->input('ticket id') ?? 0);
        $sessionIds = $request->input('session_ids') ?? $request->input('session ids') ?? [];
        if (!is_array($sessionIds)) {
            $sessionIds = [];
        }

        $eventTicketIds = EventTicket::where('event_id', $event->id)->pluck('id')->toArray();
        $alreadyRegistered = Registration::where('attendee_id', $attendee->id)
            ->whereIn('ticket_id', $eventTicketIds)
            ->exists();

        if ($alreadyRegistered) {
            return response()->json([
                'message' => 'User already registered',
            ], 401);
        }

        $ticket = EventTicket::where('id', $ticketId)
            ->where('event_id', $event->id)
            ->first();

        if (!$ticket) {
            return response()->json([
                'message' => 'Ticket is no longer available',
            ], 401);
        }

        $validity = $this->evaluateTicketValidity($ticket);
        if (!$validity['available']) {
            return response()->json([
                'message' => 'Ticket is no longer available',
            ], 401);
        }

        DB::transaction(function () use ($attendee, $ticket, $sessionIds) {
            $registration = Registration::create([
                'attendee_id' => $attendee->id,
                'ticket_id' => $ticket->id,
                'registration_time' => now()->toDateTimeString(),
            ]);

            foreach ($sessionIds as $sid) {
                $sessionId = (int) $sid;
                if ($sessionId > 0 && ConferenceSession::where('id', $sessionId)->exists()) {
                    $registration->sessions()->syncWithoutDetaching([$sessionId]);
                }
            }
        });

        return response()->json([
            'message' => 'Registration successful',
        ], 200);
    }

    public function registrations(Request $request): JsonResponse
    {
        $attendee = $this->findAttendeeByToken($request);
        if (!$attendee) {
            return response()->json([
                'message' => 'User not logged in',
            ], 401);
        }

        $regs = Registration::where('attendee_id', $attendee->id)
            ->with(['ticket.event.organizer', 'sessions'])
            ->orderBy('id', 'asc')
            ->get();

        $payload = $regs->map(function (Registration $reg) {
            $event = optional(optional($reg->ticket)->event);
            $organizer = optional($event)->organizer;

            return [
                'event' => [
                    'id' => $event->id ? (int) $event->id : null,
                    'name' => $event->name ? (string) $event->name : null,
                    'slug' => $event->slug ? (string) $event->slug : null,
                    'date' => $event->date ? (string) $event->date : null,
                    'organizer' => [
                        'id' => $organizer->id ? (int) $organizer->id : null,
                        'name' => $organizer->name ? (string) $organizer->name : null,
                        'slug' => $organizer->slug ? (string) $organizer->slug : null,
                    ],
                ],
                'session_ids' => $reg->sessions->pluck('id')->map(fn($id) => (int) $id)->values(),
            ];
        })->values();

        return response()->json([
            'registrations' => $payload,
        ], 200);
    }

    private function findAttendeeByToken(Request $request): ?Attendee
    {
        $token = trim((string) $request->query('token', ''));
        if ($token === '') {
            $authHeader = (string) $request->header('Authorization', '');
            if (str_starts_with($authHeader, 'Bearer ')) {
                $token = trim(substr($authHeader, 7));
            }
        }

        if ($token === '') {
            return null;
        }

        return Attendee::where('login_token', $token)->first();
    }

    private function evaluateTicketValidity(EventTicket $ticket): array
    {
        $raw = $ticket->special_validity;
        if ($raw === null || trim((string) $raw) === '') {
            return ['description' => null, 'available' => true];
        }

        $decoded = json_decode((string) $raw, true);
        if (is_array($decoded) && isset($decoded['type'])) {
            if ($decoded['type'] === 'date' && !empty($decoded['date'])) {
                try {
                    $dt = Carbon::parse($decoded['date']);
                    $desc = 'Available until ' . $dt->format('F j, Y');
                    $available = Carbon::now()->lessThanOrEqualTo($dt);
                    return ['description' => $desc, 'available' => $available];
                } catch (\Throwable) {
                    return ['description' => 'Available until ' . $decoded['date'], 'available' => true];
                }
            }

            if ($decoded['type'] === 'amount' && isset($decoded['amount'])) {
                $maxAmount = (int) $decoded['amount'];
                $soldCount = Registration::where('ticket_id', $ticket->id)->count();
                $desc = $maxAmount . ' tickets available';
                return ['description' => $desc, 'available' => $soldCount < $maxAmount];
            }
        }

        return ['description' => (string) $raw, 'available' => true];
    }
}