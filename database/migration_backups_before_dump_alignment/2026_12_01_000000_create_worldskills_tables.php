<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organizers', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name', 45);
            $table->string('slug', 45);
            $table->string('email', 255)->nullable();
            $table->string('password_hash', 255);
        });

        Schema::create('attendees', function (Blueprint $table) {
            $table->increments('id');
            $table->string('firstname', 45);
            $table->string('lastname', 45);
            $table->string('username', 45);
            $table->string('email', 255);
            $table->string('registration_code', 6);
            $table->string('login_token', 255)->nullable();
        });

        Schema::create('events', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('organizer_id');
            $table->string('name', 45)->nullable();
            $table->string('slug', 45)->nullable();
            $table->date('date')->nullable();

            $table->foreign('organizer_id')
                ->references('id')->on('organizers');
        });

        Schema::create('event_tickets', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('event_id');
            $table->string('name', 45)->nullable();
            $table->decimal('cost', 9, 2)->nullable();
            $table->string('special_validity', 255)->nullable();

            $table->foreign('event_id')
                ->references('id')->on('events');
        });

        Schema::create('channels', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('event_id');
            $table->string('name', 45)->nullable();

            $table->foreign('event_id')
                ->references('id')->on('events');
        });

        Schema::create('rooms', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('channel_id');
            $table->string('name', 45)->nullable();
            $table->integer('capacity')->nullable();

            $table->foreign('channel_id')
                ->references('id')->on('channels');
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('room_id');
            $table->string('title', 255);
            $table->mediumText('description')->nullable();
            $table->string('speaker', 45)->nullable();
            $table->dateTime('start');
            $table->dateTime('end');
            $table->enum('type', ['talk', 'workshop']);
            $table->decimal('cost', 9, 2)->nullable();

            $table->foreign('room_id')
                ->references('id')->on('rooms');
        });

        Schema::create('registrations', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('attendee_id');
            $table->unsignedInteger('ticket_id');
            $table->dateTime('registration_time')->nullable();

            $table->foreign('attendee_id')
                ->references('id')->on('attendees');

            $table->foreign('ticket_id')
                ->references('id')->on('event_tickets');
        });

        Schema::create('session_registrations', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('registration_id');
            $table->unsignedInteger('session_id');

            $table->foreign('registration_id')
                ->references('id')->on('registrations');

            $table->foreign('session_id')
                ->references('id')->on('sessions');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('session_registrations');
        Schema::dropIfExists('registrations');
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('rooms');
        Schema::dropIfExists('channels');
        Schema::dropIfExists('event_tickets');
        Schema::dropIfExists('events');
        Schema::dropIfExists('attendees');
        Schema::dropIfExists('organizers');
    }
};
