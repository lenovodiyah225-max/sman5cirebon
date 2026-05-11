<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasOne;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role', 'nisn_nip', 'avatar', 'google_id', 'avatar_google'];

    public function finalAverage(): HasOne
    {
        return $this->hasOne(FinalAverage::class);
    }

    public function snbpSubmission(): HasOne
    {
        return $this->hasOne(SnbpSubmission::class);
    }
}
