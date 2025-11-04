<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'listing_id',
        'seller_id',
        'buyer_id',
        'transaction_type',
        'status',
        'price',
        'meeting_address',
        'meeting_date',
        'completed_at'
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'meeting_date' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function listing()
    {
        return $this->belongsTo(Listing::class)->with(['category', 'location', 'user', 'mainImage']);
    }

    public function seller()
    {
        return $this->belongsTo(User::class, 'seller_id')->with(['role', 'location']);
    }

    public function buyer()
    {
        return $this->belongsTo(User::class, 'buyer_id')->with(['role', 'location']);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function complete()
    {
        $this->update([
            'status' => 'completed',
            'completed_at' => now()
        ]);
    }
}
