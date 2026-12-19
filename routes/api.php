<?php

use App\Http\Controllers\Api\V1\IngestWeightController;
use App\Http\Controllers\Api\V1\RecordController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Zařízení (Arduino) – autentizace klíčem X-Api-Key
Route::prefix('v1')->middleware(['throttle:ingest', 'device'])->group(function () {
    Route::post('ingest/weight', IngestWeightController::class)->name('api.ingest.weight');
});

// Interní API s osobním tokenem (Sanctum), token je vázaný na jedno včelařství
Route::prefix('v1')->middleware(['auth:sanctum', 'token.tenant', 'throttle:60,1'])->group(function () {
    Route::get('locations', [RecordController::class, 'locations']);
    Route::get('hives', [RecordController::class, 'hives']);
    Route::get('harvests', [RecordController::class, 'harvests']);
    Route::post('harvests', [RecordController::class, 'storeHarvest']);
    Route::get('treatments', [RecordController::class, 'treatments']);
    Route::post('treatments', [RecordController::class, 'storeTreatment']);
});
