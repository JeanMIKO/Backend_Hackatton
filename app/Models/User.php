<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'role_id',
        'localisation_id',
        'avatar',
        'description',
        'is_active'
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];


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
            'is_active' => 'boolean',
        ];
    }

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function localisation()
    {
        return $this->belongsTo(Localisation::class);
    }

    public function listings()
    {
        return $this->hasMany(Listing::class);
    }

    public function sentMessages()
    {
        return $this->hasMany(Message::class, 'sender_id');
    }

    public function conversations()
    {
        return $this->hasMany(Conversation::class, 'user_one_id')
            ->orWhere('user_two_id', $this->id);
    }

    public function transactionsAsSeller()
    {
        return $this->hasMany(Transaction::class, 'vendeur_id');
    }

    public function transactionsAsBuyer()
    {
        return $this->hasMany(Transaction::class, 'acheteur_id');
    }

    public function favorites()
    {
        return $this->hasMany(Favorite::class);
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }

    public function preference()
    {
        return $this->hasOne(UserPreference::class);
    }

    public function isParticular()
    {
        return $this->role->name === 'particulier';
    }

    public function isOng()
    {
        return $this->role->name === 'ong';
    }

    public function isArtisan()
    {
        return $this->role->name === 'artisan';
    }

    public function isEnterprise()
    {
        return $this->role->name === 'entreprise';
    }

    public function isAdmin()
    {
        return $this->role->name === 'admin';
    }

    public function canListItems()
    {
        return in_array($this->role->name, ['particulier', 'entreprise']);
    }

    public function canReserveItems()
    {
        return in_array($this->role->name, ['particulier', 'ong', 'artisan']);
    }

    public function getUserTypeAttribute()
    {
        return [
            'particulier' => 'Particulier',
            'ong' => 'ONG',
            'artisan' => 'Artisan',
            'entreprise' => 'Entreprise',
            'admin' => 'Administrateur'
        ][$this->role->name] ?? 'Utilisateur';
    }

    // Notifications
    public function sendEmailVerificationNotification()
    {
        $this->notify(new \App\Notifications\VerifyEmail);
    }

    public function sendPasswordResetNotification($token)
    {
        $this->notify(new \App\Notifications\ResetPassword($token));
    }
}




