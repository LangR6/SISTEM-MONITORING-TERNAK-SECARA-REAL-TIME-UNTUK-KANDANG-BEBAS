
<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\TrackerLocationController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// API menerima data GPS dari LoRa Gateway
Route::post(
    '/tracker/location',
    [TrackerLocationController::class, 'store']
);
