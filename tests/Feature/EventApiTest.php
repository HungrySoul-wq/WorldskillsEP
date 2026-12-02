<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

class EventApiTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->createLegacySchema();
    }

    public function test_events_endpoint_returns_upcoming_events_in_date_order(): void
    {
        $organizerId = $this->createOrganizer();
        $firstEvent = $this->createEvent($organizerId, 'Second event', 'second-event', now()->addDays(2)->toDateString());
        $secondEvent = $this->createEvent($organizerId, 'First event', 'first-event', now()->addDay()->toDateString());
        $this->createEvent($organizerId, 'Past event', 'past-event', now()->subDay()->toDateString());

        $response = $this->getJson('/api/v1/events');

        $response->assertOk()
            ->assertJsonCount(2, 'events')
            ->assertJsonPath('events.0.id', $secondEvent)
            ->assertJsonPath('events.1.id', $firstEvent)
            ->assertJsonPath('events.0.organizer.slug', 'demo-organizer');
    }

    public function test_event_detail_returns_channels_rooms_sessions_and_tickets(): void
    {
        [$organizerId, $eventId, $ticketId, $sessionId] = $this->createEventStructure();

        $this->getJson('/api/v1/organizers/demo-organizer/events/demo-event')
            ->assertOk()
            ->assertJsonPath('id', $eventId)
            ->assertJsonPath('channels.0.rooms.0.sessions.0.id', $sessionId)
            ->assertJsonPath('tickets.0.id', $ticketId)
            ->assertJsonPath('tickets.0.available', true);
    }

    public function test_event_detail_returns_404_for_missing_organizer_and_event(): void
    {
        $this->getJson('/api/v1/organizers/missing/events/demo-event')
            ->assertNotFound()
            ->assertJsonPath('message', 'Organizer not found');

        $this->createEventStructure();

        $this->getJson('/api/v1/organizers/demo-organizer/events/missing')
            ->assertNotFound()
            ->assertJsonPath('message', 'Event not found');
    }

    public function test_login_and_logout_use_the_assignment_token_contract(): void
    {
        $attendeeId = $this->createAttendee();

        $login = $this->postJson('/api/v1/login', [
            'lastname' => 'Tester',
            'registration_code' => 'ABC123',
        ]);

        $login->assertOk()
            ->assertJsonPath('firstname', 'Test')
            ->assertJsonPath('token', md5('testuser'));

        $token = $login->json('token');

        $this->postJson('/api/v1/logout?token=' . $token)
            ->assertOk()
            ->assertJsonPath('message', 'Logout success');

        $this->assertNull(DB::table('attendees')->where('id', $attendeeId)->value('login_token'));
    }

    public function test_invalid_login_returns_401(): void
    {
        $this->postJson('/api/v1/login', [
            'lastname' => 'Nobody',
            'registration_code' => 'NOPE00',
        ])->assertUnauthorized()->assertJsonPath('message', 'Invalid login');
    }

    public function test_registration_succeeds_and_appears_in_attendee_registrations(): void
    {
        [, , $ticketId, $sessionId] = $this->createEventStructure();
        $this->createAttendee('token-123');

        $this->postJson('/api/v1/organizers/demo-organizer/events/demo-event/registration?token=token-123', [
            'ticket_id' => $ticketId,
            'session_ids' => [$sessionId],
        ])->assertOk()->assertJsonPath('message', 'Registration successful');

        $this->getJson('/api/v1/registrations?token=token-123')
            ->assertOk()
            ->assertJsonCount(1, 'registrations')
            ->assertJsonPath('registrations.0.event.slug', 'demo-event')
            ->assertJsonPath('registrations.0.session_ids.0', $sessionId);
    }

    public function test_registration_rejects_duplicate_and_sessions_from_another_event(): void
    {
        [, , $ticketId, $sessionId] = $this->createEventStructure();
        $otherOrganizer = $this->createOrganizer('other-organizer');
        $otherEventId = $this->createEvent($otherOrganizer, 'Other event', 'other-event', now()->addDays(3)->toDateString());
        $otherChannelId = DB::table('channels')->insertGetId(['event_id' => $otherEventId, 'name' => 'Other channel']);
        $otherRoomId = DB::table('rooms')->insertGetId(['channel_id' => $otherChannelId, 'name' => 'Other room', 'capacity' => 20]);
        $foreignSessionId = DB::table('sessions')->insertGetId([
            'room_id' => $otherRoomId,
            'title' => 'Foreign session',
            'description' => null,
            'speaker' => 'Speaker',
            'start' => now()->addDay()->toDateTimeString(),
            'end' => now()->addDay()->addHour()->toDateTimeString(),
            'type' => 'talk',
            'cost' => 0,
        ]);

        $this->createAttendee('token-123');

        $this->postJson('/api/v1/organizers/demo-organizer/events/demo-event/registration?token=token-123', [
            'ticket_id' => $ticketId,
            'session_ids' => [$foreignSessionId],
        ])->assertStatus(422)->assertJsonPath('message', 'Invalid session IDs');

        $this->postJson('/api/v1/organizers/demo-organizer/events/demo-event/registration?token=token-123', [
            'ticket_id' => $ticketId,
            'session_ids' => [$sessionId],
        ])->assertOk();

        $this->postJson('/api/v1/organizers/demo-organizer/events/demo-event/registration?token=token-123', [
            'ticket_id' => $ticketId,
            'session_ids' => [$sessionId],
        ])->assertUnauthorized()->assertJsonPath('message', 'User already registered');
    }

    public function test_registration_requires_a_valid_token_and_ticket(): void
    {
        [, , $ticketId] = $this->createEventStructure();

        $this->postJson('/api/v1/organizers/demo-organizer/events/demo-event/registration', [
            'ticket_id' => $ticketId,
        ])->assertUnauthorized()->assertJsonPath('message', 'User not logged in');

        $this->createAttendee('token-123');

        $this->postJson('/api/v1/organizers/demo-organizer/events/demo-event/registration?token=token-123', [
            'ticket_id' => 99999,
        ])->assertUnauthorized()->assertJsonPath('message', 'Ticket is no longer available');
    }

    private function createLegacySchema(): void
    {
        Schema::create('organizers', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name', 45);
            $table->string('slug', 45);
            $table->string('email')->nullable();
            $table->string('password_hash');
        });

        Schema::create('attendees', function (Blueprint $table) {
            $table->increments('id');
            $table->string('firstname', 45);
            $table->string('lastname', 45);
            $table->string('username', 45);
            $table->string('email');
            $table->string('registration_code', 6);
            $table->string('login_token')->nullable();
        });

        Schema::create('events', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('organizer_id');
            $table->string('name', 45)->nullable();
            $table->string('slug', 45)->nullable();
            $table->date('date')->nullable();
        });

        Schema::create('channels', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('event_id');
            $table->string('name', 45)->nullable();
        });

        Schema::create('rooms', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('channel_id');
            $table->string('name', 45)->nullable();
            $table->integer('capacity')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('room_id');
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('speaker', 45)->nullable();
            $table->dateTime('start');
            $table->dateTime('end');
            $table->string('type', 20);
            $table->decimal('cost', 9, 2)->nullable();
        });

        Schema::create('event_tickets', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('event_id');
            $table->string('name', 45)->nullable();
            $table->decimal('cost', 9, 2)->nullable();
            $table->string('special_validity', 255)->nullable();
        });

        Schema::create('registrations', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('attendee_id');
            $table->integer('ticket_id');
            $table->dateTime('registration_time')->nullable();
        });

        Schema::create('session_registrations', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('registration_id');
            $table->integer('session_id');
        });
    }

    private function createOrganizer(string $slug = 'demo-organizer'): int
    {
        return DB::table('organizers')->insertGetId([
            'name' => 'Demo Organizer',
            'slug' => $slug,
            'email' => $slug . '@example.test',
            'password_hash' => md5('password'),
        ]);
    }

    private function createEvent(int $organizerId, string $name, string $slug, string $date): int
    {
        $eventId = DB::table('events')->insertGetId([
            'organizer_id' => $organizerId,
            'name' => $name,
            'slug' => $slug,
            'date' => $date,
        ]);

        return $eventId;
    }

    private function createAttendee(string $token = ''): int
    {
        return DB::table('attendees')->insertGetId([
            'firstname' => 'Test',
            'lastname' => 'Tester',
            'username' => 'testuser',
            'email' => 'test@example.test',
            'registration_code' => 'ABC123',
            'login_token' => $token !== '' ? $token : null,
        ]);
    }

    private function createEventStructure(): array
    {
        $organizerId = $this->createOrganizer();
        $eventId = $this->createEvent(
            $organizerId,
            'Demo Event',
            'demo-event',
            now()->addDays(5)->toDateString()
        );

        $channelId = DB::table('channels')->insertGetId([
            'event_id' => $eventId,
            'name' => 'Main channel',
        ]);

        $roomId = DB::table('rooms')->insertGetId([
            'channel_id' => $channelId,
            'name' => 'Main room',
            'capacity' => 100,
        ]);

        $sessionId = DB::table('sessions')->insertGetId([
            'room_id' => $roomId,
            'title' => 'Opening talk',
            'description' => 'Description',
            'speaker' => 'Speaker',
            'start' => now()->addDays(5)->toDateTimeString(),
            'end' => now()->addDays(5)->addHour()->toDateTimeString(),
            'type' => 'talk',
            'cost' => 0,
        ]);

        $ticketId = DB::table('event_tickets')->insertGetId([
            'event_id' => $eventId,
            'name' => 'Standard',
            'cost' => 10,
            'special_validity' => null,
        ]);

        return [$organizerId, $eventId, $ticketId, $sessionId];
    }
}