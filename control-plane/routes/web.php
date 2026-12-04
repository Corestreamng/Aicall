<?php

use App\Http\Controllers\Web\AdminPortalController;
use App\Http\Controllers\Web\AuthController;
use Illuminate\Support\Facades\Route;

// Public presentation page
Route::get('/', [AdminPortalController::class, 'landing'])->name('landing');

// Authentication
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post')->middleware('throttle:10,1');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Operations console (signed-in operators only)
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [AdminPortalController::class, 'dashboard'])->name('admin.dashboard');
    Route::get('/principals', [AdminPortalController::class, 'principals'])->name('admin.principals');
    Route::get('/knowledge', [AdminPortalController::class, 'knowledge'])->name('admin.knowledge');
    Route::get('/campaigns', [AdminPortalController::class, 'campaigns'])->name('admin.campaigns');
    Route::get('/campaigns/create', [AdminPortalController::class, 'createCampaign'])->name('admin.campaigns.create');
    Route::get('/campaigns/{campaign}', [AdminPortalController::class, 'showCampaign'])->name('admin.campaigns.show');
    Route::get('/calls', [AdminPortalController::class, 'calls'])->name('admin.calls');
    Route::get('/contacts', [AdminPortalController::class, 'contacts'])->name('admin.contacts');
    Route::get('/escalations', [AdminPortalController::class, 'escalations'])->name('admin.escalations');
    Route::get('/compliance', [AdminPortalController::class, 'compliance'])->name('admin.compliance');
    Route::get('/settings', [AdminPortalController::class, 'settings'])->name('admin.settings');
    Route::post('/settings', [AdminPortalController::class, 'updateSettings'])->name('admin.settings.update');

    // /admin/* aliases
    Route::prefix('admin')->group(function () {
        foreach (['dashboard', 'principals', 'knowledge', 'campaigns', 'calls', 'contacts', 'escalations', 'compliance', 'settings'] as $page) {
            Route::get("/{$page}", fn () => redirect("/{$page}"));
        }
    });
});
