<?php

namespace Tests\Feature;

use App\Models\Organizer;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class OrganizerTenantIsolationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('organizers', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name', 45);
            $table->string('slug', 45);
            $table->string('email')->nullable();
            $table->string('password_hash');
        });

        Schema::create('events', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('organizer_id');
            $table->string('name', 45)->nullable();
            $table->string('slug', 45)->nullable();
            $table->date('date')->nullable();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('events');
        Schema::dropIfExists('organizers');

        parent::tearDown();
    }

    public function test_organizer_cannot_open_another_organizers_event(): void
    {
        $firstId = DB::table('organizers')->insertGetId([
            'name' => 'First organizer',
            'slug' => 'first-organizer',
            'email' => 'first@example.test',
            'password_hash' => md5('password'),
        ]);

        $secondId = DB::table('organizers')->insertGetId([
            'name' => 'Second organizer',
            'slug' => 'second-organizer',
            'email' => 'second@example.test',
            'password_hash' => md5('password'),
        ]);

        $foreignEventId = DB::table('events')->insertGetId([
            'organizer_id' => $secondId,
            'name' => 'Private event',
            'slug' => 'private-event',
            'date' => '2027-12-10',
        ]);

        $organizer = Organizer::findOrFail($firstId);

        $this->actingAs($organizer, 'organizer')
            ->get('/events/' . $foreignEventId)
            ->assertNotFound();
    }
}