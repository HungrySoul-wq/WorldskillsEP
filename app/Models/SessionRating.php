<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SessionRating extends Model
{
    protected $table = 'session_ratings';

    public $timestamps = false;

    protected $fillable = [
        'session_id',
        'attendee_id',
        'rating',
        'rated_at',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(ConferenceSession::class, 'session_id');
    }

    public function attendee(): BelongsTo
    {
        return $this->belongsTo(Attendee::class, 'attendee_id');
    }
}