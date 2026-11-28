<?php

use App\Http\Controllers\Web\AuditLogController;
use App\Http\Controllers\Web\AuthController;
use App\Http\Controllers\Web\CarrierController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\ExceptionController;
use App\Http\Controllers\Web\ExternalDataController;
use App\Http\Controllers\Web\LocationController;
use App\Http\Controllers\Web\NotificationController;
use App\Http\Controllers\Web\ReportController;
use App\Http\Controllers\Web\ShipmentController;
use App\Http\Controllers\Web\TrackingController;
use App\Http\Controllers\Web\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('register', [AuthController::class, 'register'])->middleware('throttle:10,1');
});

Route::middleware('auth')->group(function () {
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    // Shipments (authorization is enforced by ShipmentPolicy inside each action)
    Route::resource('shipments', ShipmentController::class);
    Route::post('shipments/{shipment}/tracking', [TrackingController::class, 'store'])->name('shipments.tracking.store');
    Route::post('shipments/{shipment}/exceptions', [ExceptionController::class, 'store'])->name('shipments.exceptions.store');
    Route::get('shipments/{shipment}/weather', [ExternalDataController::class, 'weather'])->name('shipments.weather');

    Route::get('tracking', [TrackingController::class, 'index'])->name('tracking.index');
    Route::get('exceptions', [ExceptionController::class, 'index'])->name('exceptions.index');
    Route::patch('exceptions/{exception}', [ExceptionController::class, 'update'])->name('exceptions.update');

    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');

    // Admin + operator
    Route::middleware('role:admin,operator')->group(function () {
        Route::get('geocode', [ExternalDataController::class, 'geocode'])->name('geocode');
        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('reports/export', [ReportController::class, 'export'])->name('reports.export');
    });

    // Admin only
    Route::middleware('role:admin')->group(function () {
        Route::resource('carriers', CarrierController::class)->only(['index', 'store', 'destroy']);
        Route::resource('locations', LocationController::class)->only(['index', 'store', 'destroy']);
        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::patch('users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit.index');
    });
});
