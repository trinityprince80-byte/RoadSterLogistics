<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name','email','password','role','phone','country','status','privacy_consent','privacy_consent_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'privacy_consent' => 'boolean',
            'privacy_consent_at' => 'datetime',
        ];
    }

    public function orders() { return $this->hasMany(Order::class, 'buyer_id'); }
    public function watchlists() { return $this->hasMany(Watchlist::class); }
    public function notificationsLog() { return $this->hasMany(NotificationLog::class, 'user_id'); }
}
