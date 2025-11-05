<?php

namespace App\Http\Controllers;

use App\Models\Listing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ListingController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $listings = Listing::with(['category', 'user', 'localisation'])->latest()->get();
        return response()->json($listings);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'localisation_id' => 'required|exists:localisations,id',
            'title' => 'required|string',
            'description' => 'nullable|string',
            'type' => 'required|in:donation,sale,exchange',
            'price' => 'nullable|numeric|min:0',
            'status' => 'required|in:available,reserved,completed',
            'condition' => 'required|in:new,good,used',
            'is_urgent' => 'boolean',
        ]);

        $validated['user_id'] = Auth::id();

        if ($validated["type"] == "sale") {
            $validated["price"] = null;
        }

        $listing = Listing::create($validated);

        return response()->json([
            'message' => 'Annonce créée avec succès',
            'listing' => $listing->load('category', 'user','localisation')
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $listing = Listing::with(['category', 'user', 'localisation'])->findOrFail($id);
        $listing->increment('views_count');

        return response()->json($listing);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Request $request, $id)
    {
        $listing = Listing::findOrFail($id);

        if ($listing->user_id !== Auth::id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'localisation_id' => 'required|exists:localisations,id',
            'title' => 'required|string',
            'description' => 'nullable|string',
            'type' => 'required|in:donation,sale,exchange',
            'price' => 'nullable|numeric|min:0',
            'status' => 'required|in:available,reserved,completed',
            'condition' => 'required|in:new,good,used',
            'is_urgent' => 'boolean',
        ]);

        if (isset($validated["type"]) && $validated["type"] == "sale") {
            $validated["price"] = null;
        }

        $listing->update($validated);

        return response()->json([
            'message' => 'Annonce modifiée avec succès',
            'listing' => $listing
        ]);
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
        $listing = Listing::findOrFail($id);

        if ($listing->user_id !== Auth::id()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $listing->delete();

        return response()->json(['message' => 'Annonce supprimée avec succès']);
    }
}
