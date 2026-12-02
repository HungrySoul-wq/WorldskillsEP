<?php

namespace App\Services;

use App\Models\Attendee;
use App\Models\ConferenceSession;
use App\Models\Event;
use App\Models\EventTicket;
use App\Models\Registration;
use Illuminate\Support\Facades\DB;

class RegistrationService
{
    public const SUCCESS = 'success';
    public const UNAUTHENTICATED = 'unauthenticated';
    public const DUPLICATE = 'duplicate';
    public const UNAVAILABLE = 'unavailable';
    public const INVALID_SESSIONS = 'invalid_sessions';

    public function __construct(
        private readonly TicketValidityService $ticketValidity
    ) {}

    public function register(Attendee $attendee, Event $event, array $data): string
    {
        $sessionIds = array_map('intval', $data['session_ids'] ?? []);

        if (!$this->sessionsBelongToEvent($sessionIds, $event)) {
            return self::INVALID_SESSIONS;
        }

        return DB::transaction(function () use ($attendee, $event, $data, $sessionIds) {
            $lockedAttendee = Attendee::query()
                ->whereKey($attendee->getKey())
                ->lockForUpdate()
                ->first();

            if (!$lockedAttendee) {
                return self::UNAUTHENTICATED;
            }

            if ($this->alreadyRegistered($lockedAttendee, $event)) {
                return self::DUPLICATE;
            }

            $ticket = EventTicket::query()
                ->whereKey($data['ticket_id'])
                ->where('event_id', $event->getKey())
                ->lockForUpdate()
                ->first();

            if (!$ticket || !$this->ticketValidity->evaluate($ticket)['available']) {
                return self::UNAVAILABLE;
            }

            $registration = Registration::create([
                'attendee_id' => $lockedAttendee->getKey(),
                'ticket_id' => $ticket->getKey(),
                'registration_time' => now(),
            ]);

            $registration->sessions()->sync($sessionIds);

            return self::SUCCESS;
        });
    }

    private function sessionsBelongToEvent(array $sessionIds, Event $event): bool
    {
        if ($sessionIds === []) {
            return true;
        }

        $validCount = ConferenceSession::query()
            ->whereIn('id', $sessionIds)
            ->whereHas('room.channel', function ($query) use ($event) {
                $query->where('event_id', $event->getKey());
            })
            ->count();

        return $validCount === count(array_unique($sessionIds));
    }

    private function alreadyRegistered(Attendee $attendee, Event $event): bool
    {
        return Registration::query()
            ->where('attendee_id', $attendee->getKey())
            ->whereHas('ticket', function ($query) use ($event) {
                $query->where('event_id', $event->getKey());
            })
            ->exists();
    }
}