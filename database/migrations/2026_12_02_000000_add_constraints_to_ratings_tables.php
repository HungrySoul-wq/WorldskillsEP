<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('event_ratings', function (Blueprint $table) {
            $table->foreign('event_id')
                ->references('id')
                ->on('events')
                ->cascadeOnDelete();

            $table->foreign('attendee_id')
                ->references('id')
                ->on('attendees')
                ->cascadeOnDelete();
        });

        Schema::table('session_ratings', function (Blueprint $table) {
            $table->foreign('session_id')
                ->references('id')
                ->on('sessions')
                ->cascadeOnDelete();

            $table->foreign('attendee_id')
                ->references('id')
                ->on('attendees')
                ->cascadeOnDelete();
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                'ALTER TABLE event_ratings
                 ADD CONSTRAINT event_ratings_rating_check
                 CHECK (rating BETWEEN 1 AND 5)'
            );

            DB::statement(
                'ALTER TABLE session_ratings
                 ADD CONSTRAINT session_ratings_rating_check
                 CHECK (rating BETWEEN 1 AND 5)'
            );
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                'ALTER TABLE event_ratings
                 DROP CHECK event_ratings_rating_check'
            );

            DB::statement(
                'ALTER TABLE session_ratings
                 DROP CHECK session_ratings_rating_check'
            );
        }

        Schema::table('session_ratings', function (Blueprint $table) {
            $table->dropForeign(['session_id']);
            $table->dropForeign(['attendee_id']);
        });

        Schema::table('event_ratings', function (Blueprint $table) {
            $table->dropForeign(['event_id']);
            $table->dropForeign(['attendee_id']);
        });
    }
};