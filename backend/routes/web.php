<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

/**
 * This is a token API with no session-based login page — but Laravel's
 * default guest-redirect logic still calls route('login') by name when an
 * unauthenticated request doesn't send `Accept: application/json`, which
 * would otherwise throw a RouteNotFoundException (500) instead of a clean
 * 401. Naming this route lets that lookup succeed.
 */
Route::get('/login', function () {
    return response()->json(['message' => 'Unauthenticated.'], 401);
})->name('login');
