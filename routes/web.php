<?php

use App\Http\Controllers\Admin\TenantController;
use App\Http\Controllers\Tenant\MemberController;
use App\Http\Controllers\Tenant\TenantSelectController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    // Výběr včelařství (uživatel může patřit do více)
    Route::get('tenants/select', [TenantSelectController::class, 'show'])->name('tenants.select');
    Route::post('tenants/select', [TenantSelectController::class, 'store'])->name('tenants.switch');

    // Správa platformy
    Route::middleware('super_admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('tenants', [TenantController::class, 'index'])->name('tenants.index');
        Route::post('tenants', [TenantController::class, 'store'])->name('tenants.store');
        Route::patch('tenants/{tenant}', [TenantController::class, 'update'])->name('tenants.update');
        Route::post('tenants/{tenant}/enter', [TenantController::class, 'enter'])->name('tenants.enter');
    });

    // Práce uvnitř vybraného včelařství
    Route::middleware('tenant')->group(function () {
        Route::inertia('dashboard', 'dashboard')->name('dashboard');

        Route::get('members', [MemberController::class, 'index'])->name('members.index');
        Route::post('members', [MemberController::class, 'store'])->name('members.store');
        Route::patch('members/{user}', [MemberController::class, 'update'])->name('members.update');
        Route::delete('members/{user}', [MemberController::class, 'destroy'])->name('members.destroy');
    });
});

require __DIR__.'/settings.php';
