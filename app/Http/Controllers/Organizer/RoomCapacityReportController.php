<?php

namespace App\Http\Controllers\Organizer;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Organizer;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RoomCapacityReportController extends Controller
{
    private function currentOrganizer(): Organizer
    {
        /** @var Organizer $organizer */
        $organizer = Auth::guard('organizer')->user();

        return $organizer;
    }

    private function findOwnedEvent(int $eventId): Event
    {
        return $this->currentOrganizer()
            ->events()
            ->findOrFail($eventId);
    }

    public function show(int $eventId): View
    {
        $organizer = $this->currentOrganizer();
        $event = $this->findOwnedEvent($eventId);

        $totalRegistrations = $event->registrations()->count();

        $rooms = $event->rooms()
            ->with([
                'sessions' => function ($query) {
                    $query->withCount('registrations')
                        ->orderBy('start');
                },
            ])
            ->orderBy('id')
            ->get();

        $chartRows = [];

        foreach ($rooms as $room) {
            $capacity = (int) $room->capacity;

            foreach ($room->sessions as $session) {
                $isWorkshop = strtolower((string) $session->type)
                    === 'workshop';

                $attendees = $isWorkshop
                    ? (int) $session->registrations_count
                    : $totalRegistrations;

                $chartRows[] = [
                    'label' => (string) $session->title,
                    'attendees' => $attendees,
                    'capacity' => $capacity,
                    'exceeded' => $attendees > $capacity,
                ];
            }
        }

        return view('organizer.reports.room-capacity', compact(
            'organizer',
            'event',
            'chartRows'
        ));
    }
}