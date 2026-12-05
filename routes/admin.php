<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminPermissionController;
use App\Http\Controllers\Admin\AdminRoleController;
use App\Http\Controllers\Admin\AdminTenantController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->name('admin.')->group(function () {
    // Guest admin authentication routes
    Route::middleware('guest:admin')->group(function () {
        Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AdminAuthController::class, 'login'])->name('login.store');
    });

    // Protected admin panel routes
    Route::middleware('auth:admin')->group(function () {
        Route::get('/', fn () => redirect()->route('admin.dashboard'))->name('home');
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');

        // Tenant management
        Route::resource('tenants', AdminTenantController::class);
        Route::patch('tenants/{tenant}/status', [AdminTenantController::class, 'updateStatus'])
            ->name('tenants.status');
        Route::post('tenants/{tenant}/users', [AdminTenantController::class, 'storeUser'])
            ->name('tenants.users.store');
        Route::put('tenants/{tenant}/users/{user}/roles', [AdminTenantController::class, 'syncUserRoles'])
            ->name('tenants.users.roles');

        // Role management
        Route::resource('roles', AdminRoleController::class)->except(['show']);

        // Permission management
        Route::resource('permissions', AdminPermissionController::class)->except(['show']);
    });
});
