<?php

use Illuminate\Support\Facades\Route;
// use App\Http\Controllers\WarehouseController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductCategoryController;
// use App\Http\Controllers\InventoryController;
// use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\Api\Auth\{
    RegisterController,
    LoginController,
    LogoutController,
    VerifyEmailController,
    ResendVerificationController
};


Route::get('products', [ProductController::class, 'index']);
Route::get('products/{product}', [ProductController::class, 'show']);

Route::middleware(['auth:sanctum'])->group(function () {

    Route::get('user', fn($r) => $r->user());

    Route::apiResource('products', ProductController::class)->except(['index', 'show', 'update']);

    Route::match(['PUT', 'POST'], 'products/{product}', [ProductController::class, 'update']);

    // Route::apiResource('warehouses', WarehouseController::class);
    
    Route::apiResource('product-categories', ProductCategoryController::class);
    // Route::get('inventory', [InventoryController::class, 'index']);
    // Route::post('inventory/adjust', [InventoryController::class, 'adjust']);
    // Route::apiResource('invoices', InvoiceController::class);
});




Route::prefix('auth')->group(function () {

    Route::post('/register', RegisterController::class);
    Route::post('/login', LoginController::class);

    Route::get('/email/verify/{id}/{hash}', VerifyEmailController::class)
        ->middleware(['signed'])
        ->name('auth.verification.verify');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', LogoutController::class);
        Route::post('/email/resend', ResendVerificationController::class);
    });
});

Route::middleware('auth:sanctum')->get('user', fn($r) => $r->user());
