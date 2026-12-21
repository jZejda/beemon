<?php

use App\Http\Controllers\Api\CronController;
use App\Http\Controllers\Api\V1\IngestWeightController;
use App\Http\Controllers\Api\V1\IngestWeightsController;
use App\Http\Controllers\Api\V1\RecordController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Zařízení (Arduino) – autentizace klíčem X-Api-Key
Route::prefix('v1')->middleware('throttle:ingest')->group(function () {
    Route::post('ingest/weight', IngestWeightController::class)->middleware(['log.ingest', 'device'])->name('api.ingest.weight');
    // Brána s více váhami, klíč patří bráně
    Route::post('ingest/weights', IngestWeightsController::class)->middleware(['log.ingest', 'gateway'])->name('api.ingest.weights');
});

// Interní API s osobním tokenem (Sanctum), token je vázaný na jedno včelařství
Route::prefix('v1')->middleware(['auth:sanctum', 'token.tenant', 'throttle:60,1'])->group(function () {
    Route::get('locations', [RecordController::class, 'locations']);
    Route::get('hives', [RecordController::class, 'hives']);
    Route::get('journal', [RecordController::class, 'journal']);
    Route::post('journal', [RecordController::class, 'storeJournal']);
    Route::get('harvests', [RecordController::class, 'harvests']);
    Route::post('harvests', [RecordController::class, 'storeHarvest']);
    Route::get('treatments', [RecordController::class, 'treatments']);
    Route::post('treatments', [RecordController::class, 'storeTreatment']);
});

// Plánovač přes HTTP pro cron hostingu (klíč v adrese, viz CronController)
Route::get('cron/{key}', CronController::class)->middleware('throttle:30,1')->name('api.cron');
