<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Conversation extends Model
{
    use HasFactory;

    protected $fillable = ['user_one_id', 'user_two_id', 'listing_id', 'last_message_at'];

    protected $casts = [
        'last_message_at' => 'datetime',
    ];

    public function userOne()
    {
        return $this->belongsTo(User::class, 'user_one_id')->with(['role', 'location']);
    }

    public function userTwo()
    {
        return $this->belongsTo(User::class, 'user_two_id')->with(['role', 'location']);
    }

    public function listing()
    {
        return $this->belongsTo(Listing::class)->with(['category', 'location', 'mainImage']);
    }

    public function messages()
    {
        return $this->hasMany(Message::class)->latest();
    }

    public function lastMessage()
    {
        return $this->hasOne(Message::class)->latestOfMany();
    }

    public function getOtherUserAttribute()
    {
        return auth()->id() === $this->user_one_id ? $this->userTwo : $this->userOne;
    }
}
