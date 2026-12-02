<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('event_ratings', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('event_id');
            $table->unsignedInteger('attendee_id');
            $table->unsignedTinyInteger('rating');
            $table->text('comment')->nullable();
            $table->timestamp('rated_at')->useCurrent();

            $table->unique(['event_id', 'attendee_id']);
        });

        Schema::create('session_ratings', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('session_id');
            $table->unsignedInteger('attendee_id');
            $table->unsignedTinyInteger('rating');
            $table->timestamp('rated_at')->useCurrent();

            $table->unique(['session_id', 'attendee_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('session_ratings');
        Schema::dropIfExists('event_ratings');
    }
};
