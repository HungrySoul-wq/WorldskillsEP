<?php

use App\Http\Controllers\Api\V1\AttendeeApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/events', [AttendeeApiController::class, 'events']);
    Route::get('/organizers/{organizerSlug}/events/{eventSlug}', [AttendeeApiController::class, 'eventDetail']);

    Route::post('/login', [AttendeeApiController::class, 'login']);
    Route::post('/logout', [AttendeeApiController::class, 'logout']);

    Route::post('/organizers/{organizer-slug}/events/{event-slug}/registration', [AttendeeApiController::class, 'register']);
    Route::get('/registrations', [AttendeeApiController::class, 'registrations']);
});