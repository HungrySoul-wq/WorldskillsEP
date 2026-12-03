<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('event_ratings')) {
            Schema::create('event_ratings', function (Blueprint $table) {
                $table->id();
                $table->integer('event_id');
                $table->integer('attendee_id');
                $table->unsignedTinyInteger('rating');
                $table->text('comment')->nullable();
                $table->timestamp('rated_at')->useCurrent();

                $table->unique(['event_id', 'attendee_id']);
            });
        }

        if (!Schema::hasTable('session_ratings')) {
            Schema::create('session_ratings', function (Blueprint $table) {
                $table->id();
                $table->integer('session_id');
                $table->integer('attendee_id');
                $table->unsignedTinyInteger('rating');
                $table->timestamp('rated_at')->useCurrent();

                $table->unique(['session_id', 'attendee_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('session_ratings');
        Schema::dropIfExists('event_ratings');
    }
};