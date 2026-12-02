<?php

use App\Http\Controllers\Api\V1\AttendeeAuthController;
use App\Http\Controllers\Api\V1\EventController;
use App\Http\Controllers\Api\V1\OrganizerEventController;
use App\Http\Controllers\Api\V1\RegistrationController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/events', [EventController::class, 'index']);

    Route::get(
        '/organizers/{organizerSlug}/events/{eventSlug}',
        [OrganizerEventController::class, 'show']
    );

    Route::post('/login', [AttendeeAuthController::class, 'login']);
    Route::post('/logout', [AttendeeAuthController::class, 'logout']);

    Route::post(
        '/organizers/{organizerSlug}/events/{eventSlug}/registration',
        [RegistrationController::class, 'store']
    );

    Route::get('/registrations', [RegistrationController::class, 'index']);
});