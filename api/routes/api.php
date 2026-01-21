<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Public booking routes
Route::prefix('public/salons/{slug}')
    ->middleware('tenant.slug')
    ->group(function () {
        Route::get('/services', [\App\Http\Controllers\Public\PublicServiceController::class, 'index']);
        Route::get('/availability', [\App\Http\Controllers\Public\PublicAvailabilityController::class, 'index']);
        Route::post('/appointments', [\App\Http\Controllers\Public\PublicAppointmentController::class, 'store']);
    });


