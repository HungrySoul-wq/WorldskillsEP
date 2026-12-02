<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoOrganizersSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $organizerOne = $this->createOrganizer(
                'WorldSkills Demo',
                'worldskills-demo',
                'demo1@worldskills.org',
                'demopass1'
            );

            $organizerTwo = $this->createOrganizer(
                'WorldSkills Partner',
                'worldskills-partner',
                'demo2@worldskills.org',
                'demopass2'
            );

            $eventOne = $this->createEvent(
                $organizerOne,
                'Postman API Test',
                'postman-api-test',
                '2027-12-02'
            );

            $eventTwo = $this->createEvent(
                $organizerTwo,
                'Partner Demo Event',
                'partner-demo-event',
                '2027-12-10'
            );

            $ticketOne = $this->createTicket(
                $eventOne,
                'Standard ticket',
                100.00,
                null
            );

            $this->createTicket(
                $eventOne,
                'Sold out ticket',
                50.00,
                json_encode([
                    'type' => 'amount',
                    'amount' => 0,
                ])
            );

            $this->createTicket(
                $eventOne,
                'Expired ticket',
                75.00,
                json_encode([
                    'type' => 'date',
                    'date' => '2020-01-01',
                ])
            );

            $this->createTicket(
                $eventTwo,
                'Partner standard ticket',
                120.00,
                null
            );

            $channelOne = $this->createChannel(
                $eventOne,
                'Main channel'
            );

            $channelTwo = $this->createChannel(
                $eventTwo,
                'Partner channel'
            );

            $roomOne = $this->createRoom(
                $channelOne,
                'Main room',
                100
            );

            $roomTwo = $this->createRoom(
                $channelTwo,
                'Partner room',
                50
            );

            $sessionOne = $this->createSession(
                $roomOne,
                'API Testing Workshop',
                'Practical workshop for testing the WorldSkills API.',
                'Demo Speaker',
                '2027-12-02 10:00:00',
                '2027-12-02 11:00:00',
                'workshop',
                0
            );

            $this->createSession(
                $roomTwo,
                'Partner Talk',
                'Demonstration session for the partner event.',
                'Partner Speaker',
                '2027-12-10 12:00:00',
                '2027-12-10 13:00:00',
                'talk',
                0
            );

            DB::table('attendees')->insert([
                [
                    'firstname' => 'Postman',
                    'lastname' => 'Tester',
                    'username' => 'postman-tester',
                    'email' => 'postman-tester@example.test',
                    'registration_code' => 'P26012',
                    'login_token' => null,
                ],
                [
                    'firstname' => 'Invalid',
                    'lastname' => 'Login',
                    'username' => 'invalid-login',
                    'email' => 'invalid-login@example.test',
                    'registration_code' => 'X26012',
                    'login_token' => null,
                ],
            ]);

            // Keep the ticket and session IDs available in the database.
            // Postman can obtain them from the event details response.
            unset($ticketOne, $sessionOne);
        });
    }

    private function createOrganizer(
        string $name,
        string $slug,
        string $email,
        string $password
    ): int {
        return DB::table('organizers')->insertGetId([
            'name' => $name,
            'slug' => $slug,
            'email' => $email,
            'password_hash' => md5($password),
        ]);
    }

    private function createEvent(
        int $organizerId,
        string $name,
        string $slug,
        string $date
    ): int {
        return DB::table('events')->insertGetId([
            'organizer_id' => $organizerId,
            'name' => $name,
            'slug' => $slug,
            'date' => $date,
        ]);
    }

    private function createTicket(
        int $eventId,
        string $name,
        float $cost,
        ?string $validity
    ): int {
        return DB::table('event_tickets')->insertGetId([
            'event_id' => $eventId,
            'name' => $name,
            'cost' => $cost,
            'special_validity' => $validity,
        ]);
    }

    private function createChannel(int $eventId, string $name): int
    {
        return DB::table('channels')->insertGetId([
            'event_id' => $eventId,
            'name' => $name,
        ]);
    }

    private function createRoom(
        int $channelId,
        string $name,
        int $capacity
    ): int {
        return DB::table('rooms')->insertGetId([
            'channel_id' => $channelId,
            'name' => $name,
            'capacity' => $capacity,
        ]);
    }

    private function createSession(
        int $roomId,
        string $title,
        string $description,
        string $speaker,
        string $start,
        string $end,
        string $type,
        float $cost
    ): int {
        return DB::table('sessions')->insertGetId([
            'room_id' => $roomId,
            'title' => $title,
            'description' => $description,
            'speaker' => $speaker,
            'start' => $start,
            'end' => $end,
            'type' => $type,
            'cost' => $cost,
        ]);
    }
}
