<?php

use App\Http\Controllers\Api\BookingController;
use App\Http\Controllers\Api\SlotController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| GET  /api/slots?service_id=1&date=2025-10-15   → Available slots
| POST /api/bookings                              → Create a booking
|
*/

Route::get('/slots', [SlotController::class, 'index']);
Route::post('/bookings', [BookingController::class, 'store']);
