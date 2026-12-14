<?php

use App\Http\Controllers\Api\MobileApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — ParkSpot UKK (12 Entitas Standar untuk Mobile Flutter & NFC HP)
|--------------------------------------------------------------------------
*/
Route::prefix('v2')->group(function () {
    Route::get('/health', [MobileApiController::class, 'health']);

    Route::post('/auth/login', [MobileApiController::class, 'login']);
    Route::post('/auth/register', [MobileApiController::class, 'registerMember']);

    Route::get('/locations', [MobileApiController::class, 'getLocations']);
    Route::get('/locations/{idLokasi}/slots', [MobileApiController::class, 'getLocationSlots']);

    // Endpoint privat Member: wajib Bearer token dari /auth/login atau /auth/register
    Route::middleware('parkspot.api')->group(function () {
        Route::post('/bookings', [MobileApiController::class, 'createBooking']);
        Route::post('/bookings/{idLokasi}/{idParkir}/cancel', [MobileApiController::class, 'cancelBooking']);

        Route::get('/users/{idUser}/active-ticket', [MobileApiController::class, 'getActiveTicket']);
        Route::get('/users/{idUser}/transactions', [MobileApiController::class, 'getUserTransactions']);
        Route::post('/tickets/{idLokasi}/{idParkir}/qris', [MobileApiController::class, 'createTicketQris']);
        Route::post('/tickets/{idLokasi}/{idParkir}/qris/check', [MobileApiController::class, 'checkTicketQris']);

        Route::get('/users/{idUser}/vehicles', [MobileApiController::class, 'getUserVehicles']);
        Route::post('/vehicles', [MobileApiController::class, 'addOrJoinVehicle']);
        Route::post('/vehicles/remove', [MobileApiController::class, 'removeOrLeaveVehicle']);
    });

    Route::post('/nfc/tap', [MobileApiController::class, 'nfcBridgeTap']);
    Route::get('/nfc/latest', [MobileApiController::class, 'nfcBridgeLatest']);
    Route::post('/shift/nfc-open', [MobileApiController::class, 'nfcOpenShift']);
    Route::post('/payment/midtrans-callback', [MobileApiController::class, 'midtransCallback']);
});
