<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Listing;
use App\Models\Transaction;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (!$request->user()->isAdmin()) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
            return $next($request);
        });
    }

    public function dashboardStats()
    {
        $stats = [
            'total_users' => User::count(),
            'total_listings' => Listing::count(),
            'total_transactions' => Transaction::count(),
            'active_listings' => Listing::where('status', 'available')->count(),
            'completed_transactions' => Transaction::where('status', 'completed')->count(),
            'users_by_role' => User::with('role')
                ->select('role_id', DB::raw('count(*) as count'))
                ->groupBy('role_id')
                ->get(),
            'listings_by_category' => Listing::with('category')
                ->select('category_id', DB::raw('count(*) as count'))
                ->groupBy('category_id')
                ->get(),
            'recent_listings' => Listing::with(['user', 'category'])
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get(),
            'recent_transactions' => Transaction::with(['seller', 'buyer', 'listing'])
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get(),
        ];

        return response()->json($stats);
    }

    public function users(Request $request)
    {
        $users = User::with(['role', 'location'])
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json($users);
    }

    public function updateUserStatus(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'is_active' => 'required|boolean',
        ]);

        $user->update($validated);

        return response()->json($user->load(['role', 'location']));
    }

    public function listings(Request $request)
    {
        $listings = Listing::with(['user', 'category', 'location', 'mainImage'])
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json($listings);
    }

    public function transactions(Request $request)
    {
        $transactions = Transaction::with(['seller', 'buyer', 'listing.category'])
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json($transactions);
    }
}