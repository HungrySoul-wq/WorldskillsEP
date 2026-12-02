<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\EventResource;
use App\Models\Event;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;

class EventController extends Controller
{
    public function index(): JsonResponse
    {
        $events = Event::query()
            ->with('organizer')
            ->whereNotNull('date')
            ->where('date', '>=', Carbon::today()->toDateString())
            ->whereHas('organizer')
            ->orderBy('date')
            ->orderBy('id')
            ->get();

        return response()->json([
            'events' => EventResource::collection($events),
        ]);
    }
}