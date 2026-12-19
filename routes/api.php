<?php

use App\Http\Controllers\Api\V1\IngestWeightController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Zařízení (Arduino) – autentizace klíčem X-Api-Key
Route::prefix('v1')->middleware(['throttle:ingest', 'device'])->group(function () {
    Route::post('ingest/weight', IngestWeightController::class)->name('api.ingest.weight');
});
