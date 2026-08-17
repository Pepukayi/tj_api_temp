<?php

use Illuminate\Support\Facades\Route;
// use App\Http\Controllers\WarehouseController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductCategoryController;
// use App\Http\Controllers\InventoryController;
// use App\Http\Controllers\InvoiceController;
// use Laravel\Fortify\Http\Requests\EmailVerificationRequest;
use App\Http\Controllers\Api\DimAreaController;
use App\Http\Controllers\Api\DimCustomerController;
use App\Http\Controllers\Api\DimCustomerCategoryController;
use App\Http\Controllers\Api\DimDateController;
use App\Http\Controllers\Api\DimPaymentMethodController;
use App\Http\Controllers\Api\DimRoleController;
use App\Http\Controllers\Api\DimSalesRepController;
use App\Http\Controllers\Api\DimSupplierController;
use App\Http\Controllers\Api\DimWarehouseController;
use App\Http\Controllers\Api\FactInventoryMovementController;
use App\Http\Controllers\Api\FactPaymentController;
use App\Http\Controllers\Api\FactPurchaseHeaderController;
use App\Http\Controllers\Api\FactPurchaseLineController;
use App\Http\Controllers\Api\FactSalesHeaderController;
use App\Http\Controllers\Api\FactSalesLineController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\PurchaseOrderController;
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

//CJi
// use App\Models\FactSalesHeader;
// use App\Models\FactPurchaseHeader;
// use App\Models\FactPayment;
// use App\Models\FactInventoryMovement;
// use Illuminate\Support\Facades\Route;
//CJi

Route::middleware(['auth:sanctum'])->group(function () {

    Route::get('user', fn($r) => $r->user());
    // Route::post('2fa/generate', [TwoFactorController::class, 'generate']);
    // Route::post('2fa/confirm', [TwoFactorController::class, 'confirm']);
    // Route::post('2fa/recovery', [TwoFactorController::class, 'recoveryCodes']);

    // Route::apiResource('warehouses', WarehouseController::class);
    Route::apiResource('products', ProductController::class);
    Route::apiResource('product-categories', ProductCategoryController::class);
    // Route::get('inventory', [InventoryController::class, 'index']);
    // Route::post('inventory/adjust', [InventoryController::class, 'adjust']);
    // Route::apiResource('invoices', InvoiceController::class);

    // Route::post('/token-logout', function (Request $request) {
    //     $request->user()->currentAccessToken()->delete();
    //     return ['message' => 'Logged out'];
    // });

    //CJi
    // Route::get('/sales', fn () => FactSalesHeader::with(['lines.product','customer','warehouse','area','salesRep'])->paginate(20));
    // Route::get('/purchases', fn () => FactPurchaseHeader::with(['lines.product','supplier','warehouse'])->paginate(20));
    // Route::get('/payments', fn () => FactPayment::paginate(20));
    // Route::get('/inventory-movements', fn () => FactInventoryMovement::paginate(20));
    //CJi
    Route::apiResource('areas', DimAreaController::class);
    Route::apiResource('customers', DimCustomerController::class);
    Route::apiResource('customer-categories', DimCustomerCategoryController::class);
    Route::apiResource('dates', DimDateController::class);
    Route::apiResource('payment-methods', DimPaymentMethodController::class);
    Route::apiResource('roles', DimRoleController::class);
    Route::apiResource('rbac/roles', RoleController::class);
    Route::apiResource('users', UserController::class)->only(['index', 'show']);
    Route::post('users/{user}/roles', [UserController::class, 'assignRole']);
    Route::apiResource('sales-reps', DimSalesRepController::class);
    Route::apiResource('suppliers', DimSupplierController::class);
    Route::apiResource('warehouses', DimWarehouseController::class);

    Route::apiResource('purchase-orders', PurchaseOrderController::class);
    Route::post('purchase-orders/{purchaseOrder}/approve', [PurchaseOrderController::class, 'approve']);
    Route::apiResource('payments', FactPaymentController::class);
    Route::apiResource('purchase-headers', FactPurchaseHeaderController::class);
    Route::apiResource('purchase-lines', FactPurchaseLineController::class);
    Route::apiResource('sales-headers', FactSalesHeaderController::class);
    Route::apiResource('sales-lines', FactSalesLineController::class);
});


use App\Http\Controllers\Api\Auth\{
    RegisterController,
    LoginController,
    LogoutController,
    VerifyEmailController,
    ResendVerificationController
};


Route::get('products', [ProductController::class, 'index']);
Route::get('products/{product}', [ProductController::class, 'show']);

Route::get('product-categories', [ProductCategoryController::class, 'index']);
Route::get('product-categories/{productCategory}', [ProductCategoryController::class, 'show']);

Route::middleware(['auth:sanctum'])->group(function () {

    Route::get('user', fn($r) => $r->user());

    Route::apiResource('products', ProductController::class)->except(['index', 'show', 'update']);

    Route::match(['PUT', 'POST'], 'products/{product}', [ProductController::class, 'update']);

    // Route::apiResource('warehouses', WarehouseController::class);

    Route::apiResource('product-categories', ProductCategoryController::class)->except(['index', 'show']);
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
