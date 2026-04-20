<?php

use App\Http\Controllers\Api\AnalyticsController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BlogController;
use App\Http\Controllers\Api\BranchController;
use App\Http\Controllers\Api\ContactController;
use App\Http\Controllers\Api\InvoiceController;
use App\Http\Controllers\Api\PricingController;
use App\Http\Controllers\Api\ShipmentController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

// Public routes
Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);
Route::post('/shipments/track', [ShipmentController::class, 'track']);
Route::post('/shipments', [ShipmentController::class, 'store']);
Route::get('/blog', [BlogController::class, 'index']);
Route::get('/blog/{blogPost}', [BlogController::class, 'show']);
Route::get('/branches', [BranchController::class, 'index']);
Route::post('/pricing/calculate', [PricingController::class, 'calculate']);
Route::post('/contact', [ContactController::class, 'store']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);

    // Shipments
    Route::get('/shipments', [ShipmentController::class, 'index']);
    Route::get('/shipments/{shipment}', [ShipmentController::class, 'show']);
    Route::patch('/shipments/{shipment}', [ShipmentController::class, 'update']);
    Route::delete('/shipments/{shipment}', [ShipmentController::class, 'destroy']);
    Route::post('/shipments/{shipment}/events', [ShipmentController::class, 'addEvent']);

    // Invoices
    Route::get('/invoices', [InvoiceController::class, 'index']);
    Route::get('/invoices/summary', [InvoiceController::class, 'summary']);
    Route::get('/invoices/{invoice}', [InvoiceController::class, 'show']);
    Route::patch('/invoices/{invoice}', [InvoiceController::class, 'update']);

    // Analytics (admin)
    Route::get('/analytics/dashboard', [AnalyticsController::class, 'dashboard']);
    Route::get('/analytics/monthly', [AnalyticsController::class, 'monthly']);
    Route::get('/analytics/cities', [AnalyticsController::class, 'cities']);
    Route::get('/analytics/status', [AnalyticsController::class, 'statusDistribution']);

    // Users (admin)
    Route::get('/users', [UserController::class, 'index']);
    Route::get('/users/{user}', [UserController::class, 'show']);
    Route::patch('/users/{user}', [UserController::class, 'update']);
    Route::delete('/users/{user}', [UserController::class, 'destroy']);

    // Notifications (admin)
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead']);
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead']);
    Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy']);

    // Blog management (admin)
    Route::post('/blog', [BlogController::class, 'store']);
    Route::patch('/blog/{blogPost}', [BlogController::class, 'update']);
    Route::delete('/blog/{blogPost}', [BlogController::class, 'destroy']);

    // Contact messages (admin)
    Route::get('/contact-messages', [ContactController::class, 'index']);
    Route::delete('/contact-messages/{contactMessage}', [ContactController::class, 'destroy']);

    // Pricing rules (admin)
    Route::get('/pricing/rules', [PricingController::class, 'index']);
    Route::post('/pricing/rules', [PricingController::class, 'store']);
    Route::patch('/pricing/rules/{pricingRule}', [PricingController::class, 'update']);
    Route::delete('/pricing/rules/{pricingRule}', [PricingController::class, 'destroy']);
});
