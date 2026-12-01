<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Organizer extends Authenticatable
{
    protected $table = 'organizers';

    public $timestamps = false;

    protected $fillable = [
        'name',
        'slug',
        'email',
        'password_hash',
    ];

    protected $hidden = [
        'password_hash',
    ];

    public function getAuthPassword(): string
    {
        return (string) $this->password_hash;
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class, 'organizer_id');
    }
}