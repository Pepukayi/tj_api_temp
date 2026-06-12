<?php

use Illuminate\Support\Facades\Route;
// use Illuminate\Http\Request;
// use App\Http\Controllers\AuthController;
// use Laravel\Fortify\Http\Controllers\RegisteredUserController;
// use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;
// use Laravel\Fortify\Http\Controllers\TwoFactorAuthenticationController as FortifyTwoFactorController;
// use App\Http\Controllers\TwoFactorController;
// use App\Http\Controllers\WarehouseController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductCategoryController;
// use App\Http\Controllers\InventoryController;
// use App\Http\Controllers\InvoiceController;
// use Laravel\Fortify\Http\Requests\EmailVerificationRequest;

// Route::get('/', function () {
//     return response()->json(['message' => 'Welcome to the TJTRADING Inventory API']);
// });

// Route::get('/email/verify/{id}/{hash}', function (EmailVerificationRequest $request) {
//     $request->fulfill();
//     return response()->json(['message' => 'Email verified']);
// })->middleware(['signed'])->name('verification.verify');

// // Route::post('/token-login', function (Request $request) {

// //     $request->validate([
// //         'email' => 'required|email',
// //         'password' => 'required'
// //     ]);

// //     $user = User::where('email', $request->email)->first();

// //     if (! $user || ! Hash::check($request->password, $user->password)) {
// //         return response()->json(['message' => 'Invalid credentials'], 401);
// //     }

// //     return [
// //         'token' => $user->createToken('postman')->plainTextToken
// //     ];
// // });

// // Use Fortify's controllers so Fortify handles validation/actions
// Route::post('auth/register', [RegisteredUserController::class, 'store']);
// Route::post('auth/login', [AuthenticatedSessionController::class, 'store']);
// // Fortify 2FA endpoints (verify/confirm are handled by Fortify controllers)
// Route::post('auth/2fa/verify', [FortifyTwoFactorController::class, 'store']);

Route::apiResource('products', ProductController::class);

Route::middleware(['auth:sanctum'])->group(function () {

    Route::get('user', fn($r) => $r->user());
    // Route::post('2fa/generate', [TwoFactorController::class, 'generate']);
    // Route::post('2fa/confirm', [TwoFactorController::class, 'confirm']);
    // Route::post('2fa/recovery', [TwoFactorController::class, 'recoveryCodes']);

    // Route::apiResource('warehouses', WarehouseController::class);
    
    Route::apiResource('product-categories', ProductCategoryController::class);
    // Route::get('inventory', [InventoryController::class, 'index']);
    // Route::post('inventory/adjust', [InventoryController::class, 'adjust']);
    // Route::apiResource('invoices', InvoiceController::class);

    // Route::post('/token-logout', function (Request $request) {
    //     $request->user()->currentAccessToken()->delete();
    //     return ['message' => 'Logged out'];
    // });
});


use App\Http\Controllers\Api\Auth\{
    RegisterController,
    LoginController,
    LogoutController,
    VerifyEmailController,
    ResendVerificationController
};

Route::prefix('auth')->group(function () {

    Route::post('/register', RegisterController::class);
    Route::post('/login', LoginController::class);

    Route::get('/email/verify/{id}/{hash}', VerifyEmailController::class)
        ->middleware(['signed'])
        ->name('verification.verify');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', LogoutController::class);
        Route::post('/email/resend', ResendVerificationController::class);
    });
});

Route::middleware('auth:sanctum')->get('user', fn($r) => $r->user());
