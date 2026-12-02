<?php

use App\Http\Controllers\Organizer\OrganizerAuthController;
use App\Http\Controllers\Organizer\EventController;
use App\Http\Controllers\Organizer\TicketController;
use App\Http\Controllers\Organizer\SessionController;
use App\Http\Controllers\Organizer\ChannelController;
use App\Http\Controllers\Organizer\RoomController;
use App\Http\Controllers\Organizer\RoomCapacityReportController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('organizer.login');
});

Route::get('/login', [OrganizerAuthController::class, 'showLogin'])
    ->name('organizer.login');

Route::post('/login', [OrganizerAuthController::class, 'login'])
    ->name('organizer.login.submit');

Route::post('/logout', [OrganizerAuthController::class, 'logout'])
    ->name('organizer.logout');

Route::middleware('auth:organizer')->group(function () {
    Route::get('/events', [EventController::class, 'index'])
        ->name('organizer.events.index');

    Route::get('/events/create', [EventController::class, 'create'])
        ->name('organizer.events.create');

    Route::post('/events', [EventController::class, 'store'])
        ->name('organizer.events.store');

    Route::get('/events/{event}', [EventController::class, 'show'])
        ->name('organizer.events.show');

    Route::get('/events/{event}/edit', [EventController::class, 'edit'])
        ->name('organizer.events.edit');

    Route::put('/events/{event}', [EventController::class, 'update'])
        ->name('organizer.events.update');

    Route::get('/events/{event}/tickets/create', [TicketController::class, 'create'])
        ->name('organizer.tickets.create');

    Route::post('/events/{event}/tickets', [TicketController::class, 'store'])
        ->name('organizer.tickets.store');

    Route::get('/events/{event}/sessions/create', [SessionController::class, 'create'])
        ->name('organizer.sessions.create');

    Route::post('/events/{event}/sessions', [SessionController::class, 'store'])
        ->name('organizer.sessions.store');

    Route::get('/events/{event}/sessions/{session}/edit', [SessionController::class, 'edit'])
        ->name('organizer.sessions.edit');

    Route::put('/events/{event}/sessions/{session}', [SessionController::class, 'update'])
        ->name('organizer.sessions.update');

    Route::get('/events/{event}/channels/create', [ChannelController::class, 'create'])
        ->name('organizer.channels.create');

    Route::post('/events/{event}/channels', [ChannelController::class, 'store'])
        ->name('organizer.channels.store');

    Route::get('/events/{event}/rooms/create', [RoomController::class, 'create'])
        ->name('organizer.rooms.create');

    Route::post('/events/{event}/rooms', [RoomController::class, 'store'])
        ->name('organizer.rooms.store');

    Route::get('/events/{event}/reports/room-capacity', [RoomCapacityReportController::class, 'show'])
        ->name('organizer.reports.room-capacity');
});