<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Listing extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'category_id',
        'location_id',
        'title',
        'description',
        'type',
        'price',
        'status',
        'condition',
        'views_count',
        'favorites_count',
        'is_urgent'
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'is_urgent' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class)->with(['role', 'location']);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function localisation()
    {
        return $this->belongsTo(Localisation::class);
    }

    public function images()
    {
        return $this->hasMany(ListingImage::class);
    }

    public function conversations()
    {
        return $this->hasMany(Conversation::class);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }

    public function favorites()
    {
        return $this->hasMany(Favorite::class);
    }

    public function mainImage()
    {
        return $this->hasOne(ListingImage::class)->where('is_main', true);
    }

    public function incrementViews()
    {
        $this->increment('views_count');
    }

    public function updateFavoritesCount()
    {
        $this->favorites_count = $this->favorites()->count();
        $this->save();
    }

    public function isAvailable()
    {
        return $this->status === 'available';
    }
}
