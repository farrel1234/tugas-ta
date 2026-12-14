<?php

use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\GateController;
use App\Http\Controllers\KioskController;
use App\Http\Controllers\KioskSettingController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\MenuController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

// 1. Halaman Public & Digital Signage Kiosk (Data dinamis dari database)
Route::get('/', [KioskController::class, 'index'])->name('kiosk.index');
Route::get('/kiosk', [KioskController::class, 'index']);

// 1.1 API Scanner Gerbang Masuk (KTP/QR/RFID Pengunjung)
Route::post('/api/scan', [GateController::class, 'scan'])->name('api.scan');

// 1.2 API Live Traffic Gerbang (Dashboard Real-time Telemetry)
Route::get('/api/live-traffic', [GateController::class, 'liveTraffic'])->name('api.live-traffic');

// 1.3 API Live Demografi Pengunjung
Route::get('/api/demographics', [KioskController::class, 'getDemographicStats'])->name('api.demographics');

// 1.4 API Heartbeat & Offline-First Gate Resilience
Route::post('/api/kiosk/heartbeat', [GateController::class, 'heartbeat'])->name('api.kiosk.heartbeat');
Route::get('/api/kiosk/offline-snapshot', [GateController::class, 'offlineSnapshot'])->name('api.kiosk.offline-snapshot');
Route::post('/api/kiosk/sync-offline-logs', [GateController::class, 'syncOfflineLogs'])->name('api.kiosk.sync-offline-logs');

// 2. Rute Autentikasi (Login untuk guest)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

// 3. Rute Logout (Khusus user yang terautentikasi)
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// 4. Rute Admin CMS (Dilindungi middleware 'auth')
Route::middleware(['auth'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [MenuController::class, 'index'])->name('dashboard');
    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics');
    Route::post('/analytics/ask', [AnalyticsController::class, 'ask'])->name('analytics.ask');
    Route::get('/analytics/export', [AnalyticsController::class, 'export'])->name('analytics.export');
    Route::get('/members', [MemberController::class, 'index'])->name('members.index');
    Route::get('/members/export', [MemberController::class, 'export'])->name('members.export');
    Route::put('/members/{member}/status', [MemberController::class, 'updateStatus'])->name('members.update-status');

    // Pengaturan Dinamis Kiosk, Running Text, Heartbeat & Remote Control
    Route::get('/settings', [KioskSettingController::class, 'index'])->name('settings.index');
    Route::put('/settings', [KioskSettingController::class, 'update'])->name('settings.update');
    Route::post('/settings/remote-refresh', [KioskSettingController::class, 'remoteRefresh'])->name('settings.remote-refresh');
    Route::post('/settings/quick-remote', [KioskSettingController::class, 'quickRemoteAction'])->name('settings.quick-remote');
    Route::get('/settings/heartbeat-status', [KioskSettingController::class, 'heartbeatStatus'])->name('settings.heartbeat-status');

    Route::post('/menus', [MenuController::class, 'store'])->name('menus.store');
    Route::get('/menus/{menu}/edit', [MenuController::class, 'edit'])->name('menus.edit');
    Route::put('/menus/{menu}', [MenuController::class, 'update'])->name('menus.update');
    Route::delete('/menus/{menu}', [MenuController::class, 'destroy'])->name('menus.destroy');
    Route::post('/menus/{id}/restore', [MenuController::class, 'restore'])->name('menus.restore');
    Route::delete('/menus/{id}/force-delete', [MenuController::class, 'forceDelete'])->name('menus.force-delete');

    // Pengelolaan Langkah / Slide spesifik
    Route::post('/menus/{menu}/steps', [MenuController::class, 'storeStep'])->name('steps.store');
    Route::put('/steps/{step}', [MenuController::class, 'updateStep'])->name('steps.update');
    Route::delete('/steps/{step}', [MenuController::class, 'destroyStep'])->name('steps.destroy');
});
