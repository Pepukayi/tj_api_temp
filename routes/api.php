<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductCategoryController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\PurchaseOrderController;
use App\Http\Controllers\GoodsReceiptController;
use App\Http\Controllers\StockTransferController;
use App\Http\Controllers\PickingListController;
use App\Http\Controllers\JobCardController;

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

use App\Http\Controllers\Api\PaymentTermController;
use App\Http\Controllers\Api\CreditApplicationController;
use App\Http\Controllers\Api\CreditApprovalController;
use App\Http\Controllers\Api\CustomerCreditAccountController;
use App\Http\Controllers\Api\TradeDiscountController;

use App\Http\Controllers\Api\Auth\{
    RegisterController,
    LoginController,
    LogoutController,
    VerifyEmailController,
    ResendVerificationController
};

/*
|--------------------------------------------------------------------------
| Public Product Routes
|--------------------------------------------------------------------------
|
| These routes allow unauthenticated users to view products.
|
*/

Route::get(
    'products',
    [ProductController::class, 'index']
);

Route::get(
    'products/{product}',
    [ProductController::class, 'show']
)->whereNumber('product');


/*
|--------------------------------------------------------------------------
| Public Product Category Routes
|--------------------------------------------------------------------------
*/

Route::get(
    'product-categories',
    [ProductCategoryController::class, 'index']
);

Route::get(
    'product-categories/{productCategory}',
    [ProductCategoryController::class, 'show']
)->whereNumber('productCategory');


/*
|--------------------------------------------------------------------------
| Authentication Routes
|--------------------------------------------------------------------------
*/

Route::prefix('auth')->group(function () {

    Route::post(
        '/register',
        RegisterController::class
    );

    Route::post(
        '/login',
        LoginController::class
    );

    Route::get(
        '/email/verify/{id}/{hash}',
        VerifyEmailController::class
    )
        ->middleware(['signed'])
        ->name('auth.verification.verify');


    Route::middleware('auth:sanctum')->group(function () {

        Route::post(
            '/logout',
            LogoutController::class
        );

        Route::post(
            '/email/resend',
            ResendVerificationController::class
        );

        Route::get('/me', function (Request $request) {
            return response()->json($request->user());
        });
    });
});


/*
|--------------------------------------------------------------------------
| Authenticated API Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth:sanctum'])->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Current User
    |--------------------------------------------------------------------------
    */

    Route::get('user', function (Request $request) {
        return response()->json($request->user());
    });


    /*
    |--------------------------------------------------------------------------
    | Product Pricing
    |--------------------------------------------------------------------------
    |
    | Preview the correct selling price for a product and customer.
    |
    | Example:
    |
    | GET /api/products/15/price?customer_id=100
    |
    */

    Route::get(
        'products/{productId}/price',
        [ProductController::class, 'price']
    )->whereNumber('productId');


    /*
    |--------------------------------------------------------------------------
    | Products
    |--------------------------------------------------------------------------
    |
    | index/show are public above.
    |
    | Creation, update and delete require authentication.
    |
    */

    Route::post(
        'products',
        [ProductController::class, 'store']
    );

    Route::match(
        ['PUT', 'PATCH', 'POST'],
        'products/{product}',
        [ProductController::class, 'update']
    )->whereNumber('product');

    Route::delete(
        'products/{product}',
        [ProductController::class, 'destroy']
    )->whereNumber('product');


    /*
    |--------------------------------------------------------------------------
    | Product Categories
    |--------------------------------------------------------------------------
    */

    Route::apiResource(
        'product-categories',
        ProductCategoryController::class
    )->except([
        'index',
        'show',
    ]);


    /*
    |--------------------------------------------------------------------------
    | Master Data
    |--------------------------------------------------------------------------
    */

    Route::apiResource(
        'areas',
        DimAreaController::class
    );

    Route::apiResource(
        'customers',
        DimCustomerController::class
    );

    Route::apiResource(
        'customer-categories',
        DimCustomerCategoryController::class
    );

    Route::apiResource(
        'dates',
        DimDateController::class
    );

    Route::apiResource(
        'payment-methods',
        DimPaymentMethodController::class
    );

    Route::apiResource(
        'roles',
        DimRoleController::class
    );

    Route::apiResource(
        'sales-reps',
        DimSalesRepController::class
    );

    Route::apiResource(
        'suppliers',
        DimSupplierController::class
    );

    Route::apiResource(
        'warehouses',
        DimWarehouseController::class
    );

    Route::get(
        'warehouses/{warehouse}/on-hand',
        [StockTransferController::class, 'onHand']
    )->whereNumber('warehouse');


    /*
    |--------------------------------------------------------------------------
    | RBAC Roles
    |--------------------------------------------------------------------------
    */

    Route::apiResource(
        'rbac/roles',
        RoleController::class
    );

    Route::apiResource(
        'users',
        UserController::class
    )->only([
        'index',
        'show',
    ]);

    Route::post(
        'users/{user}/roles',
        [UserController::class, 'assignRole']
    )->whereNumber('user');


    /*
    |--------------------------------------------------------------------------
    | Purchase Orders
    |--------------------------------------------------------------------------
    */

    Route::apiResource(
        'purchase-orders',
        PurchaseOrderController::class
    );

    Route::post(
        'purchase-orders/{purchaseOrder}/approve',
        [PurchaseOrderController::class, 'approve']
    )->whereNumber('purchaseOrder');


    /*
    |--------------------------------------------------------------------------
    | Goods Receipts (GRVs)
    |--------------------------------------------------------------------------
    */

    Route::apiResource('goods-receipts', GoodsReceiptController::class)
        ->parameters(['goods-receipts' => 'goodsReceipt']);

    Route::post(
        'goods-receipts/{goodsReceipt}/confirm',
        [GoodsReceiptController::class, 'confirm']
    )->whereNumber('goodsReceipt');

    Route::get(
        'goods-receipts/{goodsReceipt}/purchase-order-document',
        [GoodsReceiptController::class, 'purchaseOrderDocument']
    )->whereNumber('goodsReceipt')
        ->name('goods-receipts.purchase-order-document');


    /*
    |--------------------------------------------------------------------------
    | Payments
    |--------------------------------------------------------------------------
    */

    Route::apiResource(
        'payments',
        FactPaymentController::class
    );


    /*
    |--------------------------------------------------------------------------
    | Purchases
    |--------------------------------------------------------------------------
    */

    Route::apiResource(
        'purchase-headers',
        FactPurchaseHeaderController::class
    );

    Route::apiResource(
        'purchase-lines',
        FactPurchaseLineController::class
    );


    /*
    |--------------------------------------------------------------------------
    | Sales
    |--------------------------------------------------------------------------
    */

    Route::apiResource(
        'sales-headers',
        FactSalesHeaderController::class
    );

    Route::apiResource(
        'sales-lines',
        FactSalesLineController::class
    );


    /*
    |--------------------------------------------------------------------------
    | Inventory
    |--------------------------------------------------------------------------
    */

    Route::apiResource(
        'inventory-movements',
        FactInventoryMovementController::class
    );

    Route::apiResource(
            'payment-terms',
            PaymentTermController::class
        );

    Route::apiResource(
        'credit-applications',
        CreditApplicationController::class
    );

    Route::post(
        'credit-applications/{creditApplication}/submit',
        [
            CreditApplicationController::class,
            'submit',
        ]
    );

    Route::post(
        'credit-applications/{creditApplication}/approve',
        [
            CreditApprovalController::class,
            'approve',
        ]
    )->whereNumber('creditApplication');


    Route::post(
        'credit-applications/{creditApplication}/reject',
        [
            CreditApprovalController::class,
            'reject',
        ]
    )->whereNumber('creditApplication');

    Route::apiResource(
        'credit-accounts',
        CustomerCreditAccountController::class
    )
    ->only([
        'index',
        'show',
    ]);

    Route::get(
        'customers/{customerId}/credit',
        [
            CustomerCreditAccountController::class,
            'customerCredit',
        ]
    )
    ->whereNumber('customerId');

    Route::post(
        'customers/{customerId}/credit/check-trade',
        [
            CustomerCreditAccountController::class,
            'checkTrade',
        ]
    )
    ->whereNumber('customerId');

    Route::apiResource(
        'trade-discounts',
        TradeDiscountController::class
    );


    Route::apiResource('stock-transfers', StockTransferController::class)
        ->only(['index', 'store', 'show'])
        ->parameters(['stock-transfers' => 'stockTransfer']);

    Route::get('pickers', [PickingListController::class, 'pickers']);
    Route::get('orders/unpicked', [PickingListController::class, 'unpickedOrders']);

    Route::post('picking-lists/{pickingList}/confirm', [PickingListController::class, 'confirm'])
        ->whereNumber('pickingList');

    Route::apiResource('picking-lists', PickingListController::class)
        ->only(['index', 'store', 'show'])
        ->parameters(['picking-lists' => 'pickingList']);

    Route::post('job-cards/{jobCard}/status', [JobCardController::class, 'updateStatus'])
        ->whereNumber('jobCard');

    Route::post('job-cards/{jobCard}/email', [JobCardController::class, 'email'])
        ->whereNumber('jobCard');

    Route::apiResource('job-cards', JobCardController::class)
        ->only(['index', 'store', 'show'])
        ->parameters(['job-cards' => 'jobCard']);
});