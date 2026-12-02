<?php

namespace App\Http\Controllers\Organizer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Organizer\StoreChannelRequest;
use App\Models\Event;
use App\Models\Organizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ChannelController extends Controller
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

    public function create(int $eventId): View
    {
        $organizer = $this->currentOrganizer();
        $event = $this->findOwnedEvent($eventId);

        return view('organizer.channels.create', compact(
            'organizer',
            'event'
        ));
    }

    public function store(
        StoreChannelRequest $request,
        int $eventId
    ): RedirectResponse {
        $event = $this->findOwnedEvent($eventId);

        $event->channels()->create([
            'name' => trim($request->validated('name')),
        ]);

        return redirect()
            ->route('organizer.events.show', $event->id)
            ->with('status', 'Channel successfully created');
    }
}