<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CarrierController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ExceptionController;
use App\Http\Controllers\Api\ExternalDataController;
use App\Http\Controllers\Api\MapController;
use App\Http\Controllers\Api\LocationController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\ShipmentController;
use App\Http\Controllers\Api\TrackingController;
use Illuminate\Support\Facades\Route;

// Public
Route::post('register', [AuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1');

// Authenticated (Laravel Sanctum bearer token)
Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('user', [AuthController::class, 'user']);
    Route::get('dashboard', DashboardController::class);

    // Shipments: GET/POST/GET{id}/PUT|PATCH{id}/DELETE{id}
    // ->names('api.shipments') avoids clashing with the web routes named shipments.*
    Route::apiResource('shipments', ShipmentController::class)->names('api.shipments');

    Route::get('shipments/{shipment}/tracking', [TrackingController::class, 'index']);
    Route::post('shipments/{shipment}/tracking', [TrackingController::class, 'store']);

    Route::get('shipments/{shipment}/exceptions', [ExceptionController::class, 'index']);
    Route::post('shipments/{shipment}/exceptions', [ExceptionController::class, 'store']);
    Route::patch('exceptions/{exception}', [ExceptionController::class, 'update']);

    // External integrations
    Route::get('shipments/{shipment}/weather', [ExternalDataController::class, 'weather']);
    Route::get('locations/{location}/weather', [ExternalDataController::class, 'locationWeather']);
    Route::get('weather/places', [ExternalDataController::class, 'weatherPlaces'])->middleware('throttle:60,1');
    Route::get('weather/forecast', [ExternalDataController::class, 'weatherForecast'])->middleware('throttle:60,1');
    Route::get('weather/countries', [ExternalDataController::class, 'countryWeather']);
    Route::get('currency/rates', [ExternalDataController::class, 'currencyRates']);
    Route::get('currency', [ExternalDataController::class, 'currency']);
    Route::get('map/data', [MapController::class, 'data']);
    Route::get('map/search', [MapController::class, 'search'])->middleware('throttle:30,1');
    Route::get('shipments/{shipment}/position', [MapController::class, 'position']);
    Route::get('geocode', [ExternalDataController::class, 'geocode'])->middleware('role:admin,operator');

    // Notifications
    Route::get('notifications', [NotificationController::class, 'index']);
    Route::patch('notifications/{notification}/read', [NotificationController::class, 'read']);

    // Reference data: staff can read, only admins can create
    Route::middleware('role:admin,operator')->group(function () {
        Route::get('carriers', [CarrierController::class, 'index']);
        Route::get('locations', [LocationController::class, 'index']);
    });
    Route::middleware('role:admin')->group(function () {
        Route::post('carriers', [CarrierController::class, 'store']);
        Route::post('locations', [LocationController::class, 'store']);
    });
});
