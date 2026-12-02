<?php

uses(Tests\TestCase::class);

use App\Models\EventTicket;
use App\Services\TicketValidityService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    Schema::dropIfExists('registrations');

    Schema::create('registrations', function ($table) {
        $table->id();
        $table->unsignedBigInteger('ticket_id');
    });
});

afterEach(function () {
    Carbon::setTestNow();
    Schema::dropIfExists('registrations');
});

function makeTicket(?string $validity): EventTicket
{
    $ticket = new EventTicket();
    $ticket->id = 1;
    $ticket->special_validity = $validity;

    return $ticket;
}

test('ticket without restrictions is available', function () {
    $result = app(TicketValidityService::class)->evaluate(makeTicket(null));

    expect($result)->toBe([
        'description' => null,
        'available' => true,
    ]);
});

test('date restricted ticket is available through the end of its validity date', function () {
    Carbon::setTestNow('2019-06-01 23:59:59');

    $result = app(TicketValidityService::class)->evaluate(
        makeTicket('{"type":"date","date":"2019-06-01"}')
    );

    expect($result['description'])->toBe('Available until June 1, 2019')
        ->and($result['available'])->toBeTrue();
});

test('expired date restricted ticket is unavailable', function () {
    Carbon::setTestNow('2019-06-02 00:00:00');

    $result = app(TicketValidityService::class)->evaluate(
        makeTicket('{"type":"date","date":"2019-06-01"}')
    );

    expect($result['available'])->toBeFalse();
});

test('invalid date format is rejected', function () {
    $result = app(TicketValidityService::class)->evaluate(
        makeTicket('{"type":"date","date":"2019-02-30"}')
    );

    expect($result['available'])->toBeFalse();
});

test('amount restricted ticket is available while capacity remains', function () {
    DB::table('registrations')->insert([
        ['ticket_id' => 1],
        ['ticket_id' => 1],
    ]);

    $result = app(TicketValidityService::class)->evaluate(
        makeTicket('{"type":"amount","amount":3}')
    );

    expect($result['description'])->toBe('3 tickets available')
        ->and($result['available'])->toBeTrue();
});

test('amount restricted ticket is unavailable when capacity is reached', function () {
    DB::table('registrations')->insert([
        ['ticket_id' => 1],
        ['ticket_id' => 1],
    ]);

    $result = app(TicketValidityService::class)->evaluate(
        makeTicket('{"type":"amount","amount":2}')
    );

    expect($result['available'])->toBeFalse();
});

test('invalid restriction data is unavailable', function () {
    $service = app(TicketValidityService::class);

    $invalidJson = $service->evaluate(makeTicket('{invalid json'));
    $unknownType = $service->evaluate(makeTicket('{"type":"unknown"}'));

    expect($invalidJson['available'])->toBeFalse()
        ->and($unknownType['available'])->toBeFalse();
});