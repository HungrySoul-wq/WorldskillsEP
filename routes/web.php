<?php

use App\Http\Controllers\Organizer\OrganizerPortalController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('organizer.login');
});

Route::get('/login', [OrganizerPortalController::class, 'showLogin'])->name('organizer.login');
Route::post('/login', [OrganizerPortalController::class, 'login'])->name('organizer.login.submit');
Route::post('/logout', [OrganizerPortalController::class, 'logout'])->name('organizer.logout');

Route::middleware('auth:organizer')->group(function () {
    Route::get('/events', [OrganizerPortalController::class, 'eventsIndex'])->name('organizer.events.index');
    Route::get('/events/create', [OrganizerPortalController::class, 'createEvent'])->name('organizer.events.create');
    Route::post('/events', [OrganizerPortalController::class, 'storeEvent'])->name('organizer.events.store');
    Route::get('/events/{event}', [OrganizerPortalController::class, 'showEvent'])->name('organizer.events.show');
    Route::get('/events/{event}/edit', [OrganizerPortalController::class, 'editEvent'])->name('organizer.events.edit');
    Route::put('/events/{event}', [OrganizerPortalController::class, 'updateEvent'])->name('organizer.events.update');

    Route::get('/events/{event}/tickets/create', [OrganizerPortalController::class, 'createTicket'])->name('organizer.tickets.create');
    Route::post('/events/{event}/tickets', [OrganizerPortalController::class, 'storeTicket'])->name('organizer.tickets.store');

    Route::get('/events/{event}/sessions/create', [OrganizerPortalController::class, 'createSession'])->name('organizer.sessions.create');
    Route::post('/events/{event}/sessions', [OrganizerPortalController::class, 'storeSession'])->name('organizer.sessions.store');
    Route::get('/events/{event}/sessions/{session}/edit', [OrganizerPortalController::class, 'editSession'])->name('organizer.sessions.edit');
    Route::put('/events/{event}/sessions/{session}', [OrganizerPortalController::class, 'updateSession'])->name('organizer.sessions.update');

    Route::get('/events/{event}/channels/create', [OrganizerPortalController::class, 'createChannel'])->name('organizer.channels.create');
    Route::post('/events/{event}/channels', [OrganizerPortalController::class, 'storeChannel'])->name('organizer.channels.store');

    Route::get('/events/{event}/rooms/create', [OrganizerPortalController::class, 'createRoom'])->name('organizer.rooms.create');
    Route::post('/events/{event}/rooms', [OrganizerPortalController::class, 'storeRoom'])->name('organizer.rooms.store');

    Route::get('/events/{event}/reports/room-capacity', [OrganizerPortalController::class, 'roomCapacity'])->name('organizer.reports.room-capacity');
});