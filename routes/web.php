<?php

use App\Http\Controllers\Admin\TenantController;
use App\Http\Controllers\Tenant\BoxController;
use App\Http\Controllers\Tenant\DashboardController;
use App\Http\Controllers\Tenant\DeviceController;
use App\Http\Controllers\Tenant\FrameSizeController;
use App\Http\Controllers\Tenant\GatewayController;
use App\Http\Controllers\Tenant\HarvestController;
use App\Http\Controllers\Tenant\HiveCompareController;
use App\Http\Controllers\Tenant\HiveController;
use App\Http\Controllers\Tenant\HiveScanController;
use App\Http\Controllers\Tenant\IngestLogController;
use App\Http\Controllers\Tenant\JournalController;
use App\Http\Controllers\Tenant\LocationController;
use App\Http\Controllers\Tenant\MemberController;
use App\Http\Controllers\Tenant\SeasonController;
use App\Http\Controllers\Tenant\TenantSelectController;
use App\Http\Controllers\Tenant\TreatmentController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    // Výběr včelařství (uživatel může patřit do více)
    Route::get('tenants/select', [TenantSelectController::class, 'show'])->name('tenants.select');
    Route::post('tenants/select', [TenantSelectController::class, 'store'])->name('tenants.switch');

    // Cíl QR kódu na úlu: přepne včelařství a otevře úl (přihlášený člen)
    Route::get('h/{token}', HiveScanController::class)->where('token', '[a-z0-9]{16}')->name('hives.scan');

    // Správa platformy
    Route::middleware('super_admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('tenants', [TenantController::class, 'index'])->name('tenants.index');
        Route::post('tenants', [TenantController::class, 'store'])->name('tenants.store');
        Route::patch('tenants/{tenant}', [TenantController::class, 'update'])->name('tenants.update');
        Route::post('tenants/{tenant}/enter', [TenantController::class, 'enter'])->name('tenants.enter');
    });

    // Práce uvnitř vybraného včelařství
    Route::middleware('tenant')->group(function () {
        Route::get('dashboard', DashboardController::class)->name('dashboard');

        Route::get('season', SeasonController::class)->name('season.index');

        Route::get('locations', [LocationController::class, 'index'])->name('locations.index');
        Route::post('locations', [LocationController::class, 'store'])->name('locations.store');
        Route::patch('locations/{location}', [LocationController::class, 'update'])->name('locations.update');
        Route::delete('locations/{location}', [LocationController::class, 'destroy'])->name('locations.destroy');

        Route::get('hives', [HiveController::class, 'index'])->name('hives.index');
        Route::post('hives', [HiveController::class, 'store'])->name('hives.store');
        Route::get('hives/compare', HiveCompareController::class)->name('hives.compare');
        Route::get('hives/labels', [HiveController::class, 'labels'])->name('hives.labels');
        Route::get('hives/{hive}', [HiveController::class, 'show'])->name('hives.show');
        Route::patch('hives/{hive}', [HiveController::class, 'update'])->name('hives.update');
        Route::delete('hives/{hive}', [HiveController::class, 'destroy'])->name('hives.destroy');

        Route::get('frame-sizes', [FrameSizeController::class, 'index'])->name('frame-sizes.index');
        Route::post('frame-sizes', [FrameSizeController::class, 'store'])->name('frame-sizes.store');
        Route::post('frame-sizes/favorite', [FrameSizeController::class, 'favorite'])->name('frame-sizes.favorite');
        Route::delete('frame-sizes/{frameSize}', [FrameSizeController::class, 'destroy'])->name('frame-sizes.destroy');

        Route::get('boxes', [BoxController::class, 'index'])->name('boxes.index');
        Route::post('boxes', [BoxController::class, 'store'])->name('boxes.store');
        Route::post('boxes/arrange', [BoxController::class, 'arrange'])->name('boxes.arrange');
        Route::delete('boxes/{box}', [BoxController::class, 'destroy'])->name('boxes.destroy');

        Route::get('journal', [JournalController::class, 'index'])->name('journal.index');
        Route::post('journal', [JournalController::class, 'store'])->name('journal.store');
        Route::delete('journal/{intervention}', [JournalController::class, 'destroy'])->name('journal.destroy');

        Route::get('harvests', [HarvestController::class, 'index'])->name('harvests.index');
        Route::post('harvests', [HarvestController::class, 'store'])->name('harvests.store');
        Route::delete('harvests/{harvest}', [HarvestController::class, 'destroy'])->name('harvests.destroy');

        Route::get('treatments', [TreatmentController::class, 'index'])->name('treatments.index');
        Route::post('treatments', [TreatmentController::class, 'store'])->name('treatments.store');
        Route::delete('treatments/{treatment}', [TreatmentController::class, 'destroy'])->name('treatments.destroy');

        Route::get('ingest-log', IngestLogController::class)->name('ingest-log.index');
        Route::get('gateways', [GatewayController::class, 'index'])->name('gateways.index');
        Route::post('gateways', [GatewayController::class, 'store'])->name('gateways.store');
        Route::get('gateways/{gateway}', [GatewayController::class, 'show'])->name('gateways.show');
        Route::patch('gateways/{gateway}', [GatewayController::class, 'update'])->name('gateways.update');
        Route::delete('gateways/{gateway}', [GatewayController::class, 'destroy'])->name('gateways.destroy');
        Route::post('gateways/{gateway}/regenerate', [GatewayController::class, 'regenerate'])->name('gateways.regenerate');
        Route::post('gateways/{gateway}/channels', [GatewayController::class, 'storeChannel'])->name('gateways.channels.store');

        Route::post('hives/{hive}/devices', [DeviceController::class, 'store'])->name('devices.store');
        Route::patch('devices/{device}', [DeviceController::class, 'update'])->name('devices.update');
        Route::post('devices/{device}/move', [DeviceController::class, 'move'])->name('devices.move');
        Route::post('devices/{device}/regenerate', [DeviceController::class, 'regenerate'])->name('devices.regenerate');
        Route::delete('devices/{device}', [DeviceController::class, 'destroy'])->name('devices.destroy');

        Route::get('members', [MemberController::class, 'index'])->name('members.index');
        Route::post('members', [MemberController::class, 'store'])->name('members.store');
        Route::patch('members/{user}', [MemberController::class, 'update'])->name('members.update');
        Route::delete('members/{user}', [MemberController::class, 'destroy'])->name('members.destroy');
    });
});

require __DIR__.'/settings.php';
