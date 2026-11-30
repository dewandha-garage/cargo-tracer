<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ShipmentWebController;
use App\Http\Controllers\LiveTrackingController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\CarrierController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\ExceptionController;
use App\Http\Controllers\ScenarioController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\IntelligenceController;

/*
|--------------------------------------------------------------------------
| CargoTrace Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return redirect()->route('login');
});

// Guest Authentication & Public Registration
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Authenticated Routes (All Active Roles)
Route::middleware('auth')->group(function () {
    // 1. Dashboard (Role-tailored: Client Portal for Customer, Ops Command for Operator/Admin)
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // 2. Shipments Directory & Details (Accessible to All Roles: Admin, Operator, and Customer)
    Route::get('/shipments', [ShipmentWebController::class, 'index'])->name('shipments.index');
    Route::get('/shipments/create', [ShipmentWebController::class, 'create'])->name('shipments.create');
    Route::post('/shipments', [ShipmentWebController::class, 'store'])->name('shipments.store');
    Route::get('/shipments/{id}', [ShipmentWebController::class, 'show'])->name('shipments.show')->whereNumber('id');
    Route::get('/shipments/{id}/bill-of-lading', [ShipmentWebController::class, 'billOfLading'])->name('shipments.bol')->whereNumber('id');

    // 3. Tracking & Live Telemetry Radar
    Route::get('/tracking/live-radar', [LiveTrackingController::class, 'index'])->name('tracking.radar');
    Route::get('/api/live-telemetry/fleet', [LiveTrackingController::class, 'pollFleet'])->name('tracking.poll.fleet');
    Route::get('/api/live-telemetry/shipment/{id}', [LiveTrackingController::class, 'pollShipment'])->name('tracking.poll.shipment');

    // 4. Exceptions & Operational Issues (Accessible to All Roles; Scoped to Customer's Shipments)
    Route::get('/exceptions', [ExceptionController::class, 'index'])->name('exceptions.index');

    // 5. Global Intelligence Services (Accessible to All Roles)
    Route::get('/currency', [IntelligenceController::class, 'currency'])->name('intelligence.currency');
    Route::get('/intelligence/currency', [IntelligenceController::class, 'currency']);
    Route::get('/news', [IntelligenceController::class, 'news'])->name('intelligence.news');
    Route::get('/intelligence/news', [IntelligenceController::class, 'news']);
    Route::get('/weather', [IntelligenceController::class, 'weather'])->name('intelligence.weather');
    Route::get('/intelligence/weather', [IntelligenceController::class, 'weather']);

    // 6. Network & Reference: Carriers & Port Hubs Index
    Route::get('/carriers', [CarrierController::class, 'index'])->name('carriers.index');
    Route::get('/locations', [LocationController::class, 'index'])->name('locations.index');

    // 7. Notification Center
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllRead'])->name('notifications.markAllRead');

    // 8. User Profile & Settings
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::post('/settings/profile', [SettingsController::class, 'updateProfile'])->name('settings.profile');

    // =========================================================================
    // Operational Roles: Admin & Logistics Operator Only
    // =========================================================================
    Route::middleware('role:admin,operator')->group(function () {
        Route::post('/tracking/advance-waypoint/{id}', [LiveTrackingController::class, 'advanceWaypoint'])->name('tracking.advance.waypoint');
        
        // Fleet & Exceptions Management Mutations
        Route::post('/carriers/{id}', [CarrierController::class, 'update'])->name('carriers.update');
        Route::post('/locations/{id}', [LocationController::class, 'update'])->name('locations.update');

        // Analytics & Official Customs Reports
        Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
        Route::get('/reports', [ReportsController::class, 'index'])->name('reports.index');
        Route::get('/reports/export-csv', [ReportsController::class, 'exportCsv'])->name('reports.export');

        // Operational Status & Checkpoint Updates
        Route::post('/shipments/{id}/status', [ShipmentWebController::class, 'updateStatus'])->name('shipments.status');
        Route::post('/shipments/{id}/eta', [ShipmentWebController::class, 'updateEta'])->name('shipments.eta');
        Route::post('/shipments/{id}/tracking', [ShipmentWebController::class, 'addTracking'])->name('shipments.tracking');
        Route::post('/shipments/{id}/exceptions', [ShipmentWebController::class, 'reportException'])->name('shipments.exceptions.store');
        Route::patch('/shipments/{id}/exceptions/{exceptionId}', [ShipmentWebController::class, 'resolveException'])->name('shipments.exceptions.resolve');
        Route::patch('/shipments/{id}/exceptions/{exceptionId}/investigate', [ShipmentWebController::class, 'investigateException'])->name('shipments.exceptions.investigate');
    });

    // =========================================================================
    // Administrator Only: HQ Tuning & Compliance Auditing
    // =========================================================================
    Route::middleware('role:admin')->group(function () {
        Route::get('/scenario', [ScenarioController::class, 'index'])->name('scenario.index');
        Route::post('/scenario/update', [ScenarioController::class, 'update'])->name('scenario.update');
        Route::post('/scenario/reset', [ScenarioController::class, 'reset'])->name('scenario.reset');
        Route::post('/scenario/users', [ScenarioController::class, 'storeUser'])->name('scenario.user.store');
        Route::get('/audit', [AuditLogController::class, 'index'])->name('audit.index');
    });
});
