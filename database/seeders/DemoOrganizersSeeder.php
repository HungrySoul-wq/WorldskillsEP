<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoOrganizersSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $organizerOne = $this->organizer(
                'WorldSkills Demo',
                'worldskills-demo',
                'demo1@worldskills.org',
                'demopass1'
            );

            $organizerTwo = $this->organizer(
                'WorldSkills Partner',
                'worldskills-partner',
                'demo2@worldskills.org',
                'demopass2'
            );

            $eventOne = $this->event(
                $organizerOne,
                'Postman API Test',
                'postman-api-test',
                '2027-12-02'
            );

            $eventTwo = $this->event(
                $organizerTwo,
                'Partner Demo Event',
                'partner-demo-event',
                '2027-12-10'
            );

            $this->ticket($eventOne, 'Standard ticket', 100.00, null);
            $this->ticket(
                $eventOne,
                'Sold out ticket',
                50.00,
                json_encode(['type' => 'amount', 'amount' => 0])
            );
            $this->ticket(
                $eventOne,
                'Expired ticket',
                75.00,
                json_encode(['type' => 'date', 'date' => '2020-01-01'])
            );
            $this->ticket($eventTwo, 'Partner standard ticket', 120.00, null);

            $channelOne = $this->channel($eventOne, 'Main channel');
            $channelTwo = $this->channel($eventTwo, 'Partner channel');

            $roomOne = $this->room($channelOne, 'Main room', 100);
            $roomTwo = $this->room($channelTwo, 'Partner room', 50);

            $this->session(
                $roomOne,
                'API Testing Workshop',
                'Practical workshop for testing the WorldSkills API.',
                'Demo Speaker',
                '2027-12-02 10:00:00',
                '2027-12-02 11:00:00',
                'workshop',
                0
            );

            $this->session(
                $roomTwo,
                'Partner Talk',
                'Demonstration session for the partner event.',
                'Partner Speaker',
                '2027-12-10 12:00:00',
                '2027-12-10 13:00:00',
                'talk',
                0
            );

            $this->attendee(
                'postman-tester',
                'Postman',
                'Tester',
                'postman-tester@example.test',
                'P26012'
            );

            $this->attendee(
                'invalid-login',
                'Invalid',
                'Login',
                'invalid-login@example.test',
                'X26012'
            );
        });
    }

    private function organizer(string $name, string $slug, string $email, string $password): int
    {
        DB::table('organizers')->updateOrInsert(
            ['slug' => $slug],
            [
                'name' => $name,
                'email' => $email,
                'password_hash' => md5($password),
            ]
        );

        return (int) DB::table('organizers')->where('slug', $slug)->value('id');
    }

    private function event(int $organizerId, string $name, string $slug, string $date): int
    {
        DB::table('events')->updateOrInsert(
            ['organizer_id' => $organizerId, 'slug' => $slug],
            ['name' => $name, 'date' => $date]
        );

        return (int) DB::table('events')
            ->where('organizer_id', $organizerId)
            ->where('slug', $slug)
            ->value('id');
    }

    private function ticket(int $eventId, string $name, float $cost, ?string $validity): void
    {
        DB::table('event_tickets')->updateOrInsert(
            ['event_id' => $eventId, 'name' => $name],
            ['cost' => $cost, 'special_validity' => $validity]
        );
    }

    private function channel(int $eventId, string $name): int
    {
        DB::table('channels')->updateOrInsert(
            ['event_id' => $eventId, 'name' => $name],
            []
        );

        return (int) DB::table('channels')
            ->where('event_id', $eventId)
            ->where('name', $name)
            ->value('id');
    }

    private function room(int $channelId, string $name, int $capacity): int
    {
        DB::table('rooms')->updateOrInsert(
            ['channel_id' => $channelId, 'name' => $name],
            ['capacity' => $capacity]
        );

        return (int) DB::table('rooms')
            ->where('channel_id', $channelId)
            ->where('name', $name)
            ->value('id');
    }

    private function session(
        int $roomId,
        string $title,
        string $description,
        string $speaker,
        string $start,
        string $end,
        string $type,
        float $cost
    ): void {
        DB::table('sessions')->updateOrInsert(
            ['room_id' => $roomId, 'title' => $title],
            [
                'description' => $description,
                'speaker' => $speaker,
                'start' => $start,
                'end' => $end,
                'type' => $type,
                'cost' => $cost,
            ]
        );
    }

    private function attendee(
        string $username,
        string $firstname,
        string $lastname,
        string $email,
        string $registrationCode
    ): void {
        DB::table('attendees')->updateOrInsert(
            ['username' => $username],
            [
                'firstname' => $firstname,
                'lastname' => $lastname,
                'email' => $email,
                'registration_code' => $registrationCode,
            ]
        );
    }
}