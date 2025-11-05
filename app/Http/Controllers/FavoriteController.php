<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Favorite;
use App\Models\Listing;

class FavoriteController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
         $favorites = Favorite::with([
            'listing.category',
            'listing.location',
            'listing.user.role',
            'listing.mainImage'
        ])
        ->where('user_id', $request->user()->id)
        ->orderBy('created_at', 'desc')
        ->paginate(20);

        return response()->json($favorites);
    }

    public function toggle(Request $request, $listingId)
    {
        $listing = Listing::where('status', 'available')->findOrFail($listingId);

        $favorite = Favorite::where('user_id', $request->user()->id)
            ->where('listing_id', $listingId)
            ->first();

        if ($favorite) {
            $favorite->delete();
            $listing->updateFavoritesCount();
            
            return response()->json([
                'message' => 'Removed from favorites',
                'is_favorited' => false
            ]);
        } else {
            Favorite::create([
                'user_id' => $request->user()->id,
                'listing_id' => $listingId,
            ]);
            
            $listing->updateFavoritesCount();

            return response()->json([
                'message' => 'Added to favorites',
                'is_favorited' => true
            ], 201);
        }
    }

    public function check(Request $request, $listingId)
    {
        $isFavorited = Favorite::where('user_id', $request->user()->id)
            ->where('listing_id', $listingId)
            ->exists();

        return response()->json(['is_favorited' => $isFavorited]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
