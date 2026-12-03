<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('organizers')) {
            Schema::create('organizers', function (Blueprint $table) {
                $table->integer('id', true)->primary();
                $table->string('name', 45);
                $table->string('slug', 45);
                $table->string('email', 255)->nullable();
                $table->string('password_hash', 255);
            });
        }

        if (!Schema::hasTable('attendees')) {
            Schema::create('attendees', function (Blueprint $table) {
                $table->integer('id', true)->primary();
                $table->string('firstname', 45);
                $table->string('lastname', 45);
                $table->string('username', 45);
                $table->string('email', 255);
                $table->string('registration_code', 6);
                $table->string('login_token', 255)->nullable();
            });
        }

        if (!Schema::hasTable('events')) {
            Schema::create('events', function (Blueprint $table) {
                $table->integer('id', true)->primary();
                $table->integer('organizer_id');
                $table->string('name', 45)->nullable();
                $table->string('slug', 45)->nullable();
                $table->date('date')->nullable();
            });
        }

        if (!Schema::hasTable('event_tickets')) {
            Schema::create('event_tickets', function (Blueprint $table) {
                $table->integer('id', true)->primary();
                $table->integer('event_id');
                $table->string('name', 45)->nullable();
                $table->decimal('cost', 9, 2)->nullable();
                $table->string('special_validity', 255)->nullable();
            });
        }

        if (!Schema::hasTable('channels')) {
            Schema::create('channels', function (Blueprint $table) {
                $table->integer('id', true)->primary();
                $table->integer('event_id');
                $table->string('name', 45)->nullable();
            });
        }

        if (!Schema::hasTable('rooms')) {
            Schema::create('rooms', function (Blueprint $table) {
                $table->integer('id', true)->primary();
                $table->integer('channel_id');
                $table->string('name', 45)->nullable();
                $table->integer('capacity')->nullable();
            });
        }

        if (!Schema::hasTable('sessions')) {
            Schema::create('sessions', function (Blueprint $table) {
                $table->integer('id', true)->primary();
                $table->integer('room_id');
                $table->string('title', 255);
                $table->mediumText('description')->nullable();
                $table->string('speaker', 45)->nullable();
                $table->dateTime('start');
                $table->dateTime('end');
                $table->enum('type', ['talk', 'workshop']);
                $table->decimal('cost', 9, 2)->nullable();
            });
        }

        if (!Schema::hasTable('registrations')) {
            Schema::create('registrations', function (Blueprint $table) {
                $table->integer('id', true)->primary();
                $table->integer('attendee_id');
                $table->integer('ticket_id');
                $table->dateTime('registration_time')->nullable();
            });
        }

        if (!Schema::hasTable('session_registrations')) {
            Schema::create('session_registrations', function (Blueprint $table) {
                $table->integer('id', true)->primary();
                $table->integer('registration_id');
                $table->integer('session_id');
            });
        }
    }

    public function down(): void
    {
        // Preserve core tables and imported historical data.
    }
};