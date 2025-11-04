<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Notification extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'type',
        'title',
        'content',
        'related_listing_id',
        'related_conversation_id',
        'is_read'
    ];

    protected $casts = [
        'is_read' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function relatedListing()
    {
        return $this->belongsTo(Listing::class, 'related_listing_id')->with(['category', 'location', 'mainImage']);
    }

    public function relatedConversation()
    {
        return $this->belongsTo(Conversation::class, 'related_conversation_id');
    }

    public function markAsRead()
    {
        $this->update(['is_read' => true]);
    }
}
