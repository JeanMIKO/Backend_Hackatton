<?php

use App\Http\Controllers\ListingController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::middleware(['auth:sanctum'])->group(function () {
    Route::get('listings', [ListingController::class, 'index']);
    //Route::post('listings', [ListingController::class, 'store'])->middleware('role:vendeur');
    Route::post('listings', [ListingController::class, 'store']);
    Route::get('listings/{id}', [ListingController::class, 'show']);
    Route::put('listings/{id}', [ListingController::class, 'update']);
    //Route::put('listings/{id}', [ListingController::class, 'update'])->middleware('role:vendeur');
    Route::delete('listings/{id}', [ListingController::class, 'destroy']);
    //Route::delete('listings/{id}', [ListingController::class, 'destroy'])->middleware('role:vendeur');
});