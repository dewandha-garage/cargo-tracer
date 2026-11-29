<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\ShipmentApiController;
use App\Http\Controllers\Api\ResourceApiController;
use App\Http\Controllers\LiveTrackingController;

/*
|--------------------------------------------------------------------------
| CargoTrace REST API Routes (UAS Brief Slide 12 & Modern REST Standards)
|--------------------------------------------------------------------------
|
| JSON Envelope: { status: "success"|"error", data: ..., message: ... }
| Supports both unversioned aliases (exact paths from Slide 12) and /v1/*.
|
*/

// Health Check
Route::get('/health', fn () => response()->json([
    'status' => 'success',
    'service' => 'CargoTrace Telemetry API Engine',
    'version' => '2.4.0',
    'timestamp' => now()->toIso8601String(),
]));

// Authentication (Public)
Route::post('/register', [AuthApiController::class, 'register']);
Route::post('/login', [AuthApiController::class, 'login']);

// Protected API Surface (Sanctum Token)
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthApiController::class, 'logout']);
    Route::get('/user', [AuthApiController::class, 'user']);

    // Shipments & Manifests
    Route::get('/shipments', [ShipmentApiController::class, 'index']);
    Route::post('/shipments', [ShipmentApiController::class, 'store']);
    Route::get('/shipments/{id}', [ShipmentApiController::class, 'show']);
    Route::match(['put', 'patch'], '/shipments/{id}', [ShipmentApiController::class, 'update']);
    Route::delete('/shipments/{id}', [ShipmentApiController::class, 'destroy']);

    // Tracking Events & Waypoints
    Route::get('/shipments/{id}/tracking', [ShipmentApiController::class, 'tracking']);
    Route::post('/shipments/{id}/tracking', [ShipmentApiController::class, 'addTracking']);
    Route::post('/shipments/{id}/tracking-events', [ShipmentApiController::class, 'addTracking']);

    // Related Entities: Carriers & Locations
    Route::get('/carriers', [ResourceApiController::class, 'getCarriers']);
    Route::post('/carriers', [ResourceApiController::class, 'storeCarrier']);
    Route::get('/locations', [ResourceApiController::class, 'getLocations']);
    Route::post('/locations', [ResourceApiController::class, 'storeLocation']);
    Route::get('/locations/catalog', [ResourceApiController::class, 'getLocationsCatalog']);

    // Operational Exceptions
    Route::get('/shipments/{id}/exceptions', [ResourceApiController::class, 'getShipmentExceptions']);
    Route::post('/shipments/{id}/exceptions', [ResourceApiController::class, 'storeShipmentException']);
    Route::patch('/exceptions/{id}', [ResourceApiController::class, 'patchException']);

    // Live Telemetry & Radar
    Route::get('/live-telemetry/fleet', [LiveTrackingController::class, 'pollFleet']);
    Route::get('/live-telemetry/shipment/{id}', [LiveTrackingController::class, 'pollShipment']);
});

// Versioned Prefix Aliases (/api/v1/*)
Route::prefix('v1')->group(function () {
    Route::get('/health', fn () => response()->json([
        'status' => 'success',
        'service' => 'CargoTrace Telemetry API Engine',
        'version' => '2.4.0-v1',
        'timestamp' => now()->toIso8601String(),
    ]));

    Route::post('/register', [AuthApiController::class, 'register']);
    Route::post('/login', [AuthApiController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthApiController::class, 'logout']);
        Route::get('/user', [AuthApiController::class, 'user']);

        Route::get('/shipments', [ShipmentApiController::class, 'index']);
        Route::post('/shipments', [ShipmentApiController::class, 'store']);
        Route::get('/shipments/{id}', [ShipmentApiController::class, 'show']);
        Route::match(['put', 'patch'], '/shipments/{id}', [ShipmentApiController::class, 'update']);
        Route::delete('/shipments/{id}', [ShipmentApiController::class, 'destroy']);

        Route::get('/shipments/{id}/tracking', [ShipmentApiController::class, 'tracking']);
        Route::post('/shipments/{id}/tracking', [ShipmentApiController::class, 'addTracking']);
        Route::post('/shipments/{id}/tracking-events', [ShipmentApiController::class, 'addTracking']);

        Route::get('/carriers', [ResourceApiController::class, 'getCarriers']);
        Route::post('/carriers', [ResourceApiController::class, 'storeCarrier']);
        Route::get('/locations', [ResourceApiController::class, 'getLocations']);
        Route::post('/locations', [ResourceApiController::class, 'storeLocation']);
        Route::get('/locations/catalog', [ResourceApiController::class, 'getLocationsCatalog']);

        Route::get('/shipments/{id}/exceptions', [ResourceApiController::class, 'getShipmentExceptions']);
        Route::post('/shipments/{id}/exceptions', [ResourceApiController::class, 'storeShipmentException']);
        Route::patch('/exceptions/{id}', [ResourceApiController::class, 'patchException']);

        // Live Telemetry & Radar
        Route::get('/live-telemetry/fleet', [LiveTrackingController::class, 'pollFleet']);
        Route::get('/live-telemetry/shipment/{id}', [LiveTrackingController::class, 'pollShipment']);
    });
});
