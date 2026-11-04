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

use App\Http\Controllers\Api\ChartOfAccountsController;
use App\Http\Controllers\Api\GeneralLedgerController;
use App\Http\Controllers\Api\InventoryAccountingController;
use App\Http\Controllers\Api\TaxInvoiceController;
use App\Http\Controllers\Api\Stage2ResourceController;
use App\Http\Controllers\Api\Stage2ReportController;
use App\Http\Controllers\Api\Stage2WorkflowController;

use App\Http\Controllers\Api\AccountingCurrencyController;
use App\Http\Controllers\Api\CompanyFinancialProfileController;
use App\Http\Controllers\Api\FinancialYearController;
use App\Http\Controllers\Api\AccountingPeriodController;
use App\Http\Controllers\Api\AccountingPreferenceController;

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
        
    /* Stage 2.2 — Chart of Accounts */
    Route::get('accounts/hierarchy', [ChartOfAccountsController::class, 'hierarchy']);
    Route::get('accounts', [ChartOfAccountsController::class, 'index']);
    Route::post('accounts', [ChartOfAccountsController::class, 'store']);
    Route::get('accounts/{account}', [ChartOfAccountsController::class, 'show'])->whereNumber('account');
    Route::put('accounts/{account}', [ChartOfAccountsController::class, 'update'])->whereNumber('account');
    Route::post('accounts/{account}/activate', [ChartOfAccountsController::class, 'activate'])->whereNumber('account');
    Route::post('accounts/{account}/deactivate', [ChartOfAccountsController::class, 'deactivate'])->whereNumber('account');
    Route::get('account-types', [ChartOfAccountsController::class, 'types']);
    Route::post('account-types', [ChartOfAccountsController::class, 'createType']);
    Route::get('account-groups', [ChartOfAccountsController::class, 'groups']);
    Route::post('account-groups', [ChartOfAccountsController::class, 'createGroup']);
    Route::get('account-numbering', [ChartOfAccountsController::class, 'numbering']);
    Route::put('account-numbering', [ChartOfAccountsController::class, 'updateNumbering']);
    Route::get('account-mappings', [ChartOfAccountsController::class, 'mappings']);
    Route::post('account-mappings', [ChartOfAccountsController::class, 'createMapping']);
    Route::put('account-mappings/{accountMapping}', [ChartOfAccountsController::class, 'updateMapping']);

    /* Stage 2.3 — General Ledger */
    Route::get('journals', [GeneralLedgerController::class, 'journals']);
    Route::post('journals', [GeneralLedgerController::class, 'create']);
    Route::get('journals/{journal}', [GeneralLedgerController::class, 'show'])->whereNumber('journal');
    Route::put('journals/{journal}', [GeneralLedgerController::class, 'update'])->whereNumber('journal');
    Route::delete('journals/{journal}', [GeneralLedgerController::class, 'delete'])->whereNumber('journal');
    Route::post('journals/{journal}/submit', [GeneralLedgerController::class, 'submit'])->whereNumber('journal');
    Route::post('journals/{journal}/approve', [GeneralLedgerController::class, 'approve'])->whereNumber('journal');
    Route::post('journals/{journal}/reject', [GeneralLedgerController::class, 'reject'])->whereNumber('journal');
    Route::post('journals/{journal}/post', [GeneralLedgerController::class, 'post'])->whereNumber('journal');
    Route::post('journals/{journal}/reverse', [GeneralLedgerController::class, 'reverse'])->whereNumber('journal');
    Route::get('journal-lines', [GeneralLedgerController::class, 'lines']);
    Route::get('gl-entries', [GeneralLedgerController::class, 'entries']);
    Route::get('gl-accounts/{account}/balance', [GeneralLedgerController::class, 'accountBalance'])->whereNumber('account');
    Route::get('gl-accounts/{account}/transactions', [GeneralLedgerController::class, 'accountTransactions'])->whereNumber('account');
    Route::get('gl/trial-balance', [GeneralLedgerController::class, 'trialBalance']);
    Route::get('gl/general-ledger-report', [GeneralLedgerController::class, 'generalLedgerReport']);
    Route::get('gl/journal-report', [GeneralLedgerController::class, 'journalReport']);
    Route::get('gl/audit-trail', [GeneralLedgerController::class, 'audit']);

    /* Stage 2.4 — Inventory Accounting */
    Route::get('inventory-gl-mappings', [InventoryAccountingController::class, 'mappings']);
    Route::post('inventory-gl-mappings', [InventoryAccountingController::class, 'createMapping']);
    Route::put('inventory-gl-mappings/{inventoryGlMapping}', [InventoryAccountingController::class, 'updateMapping']);
    Route::get('inventory-valuation', [InventoryAccountingController::class, 'valuation']);
    Route::get('inventory-valuation/{productId}', [InventoryAccountingController::class, 'productValuation'])->whereNumber('productId');
    Route::post('inventory-accounting/receipts/{id}/post', [InventoryAccountingController::class, 'postReceipt'])->whereNumber('id');
    Route::post('inventory-accounting/issues/{id}/post', [InventoryAccountingController::class, 'postIssue'])->whereNumber('id');
    Route::post('inventory-accounting/cost-of-sales/{id}/post', [InventoryAccountingController::class, 'postCostOfSales'])->whereNumber('id');
    Route::post('inventory-accounting/adjustments/{id}/post', [InventoryAccountingController::class, 'postAdjustment'])->whereNumber('id');
    Route::post('inventory-accounting/transfers/{id}/post', [InventoryAccountingController::class, 'postTransfer'])->whereNumber('id');
    Route::get('inventory-accounting/transactions', [InventoryAccountingController::class, 'transactions']);
    Route::get('inventory-variances', [InventoryAccountingController::class, 'variances']);
    Route::post('inventory-variances/{variance}/resolve', [InventoryAccountingController::class, 'resolveVariance'])->whereNumber('variance');
    Route::get('reports/inventory-valuation', [InventoryAccountingController::class, 'valuationReport']);
    Route::get('reports/inventory-accounting', [InventoryAccountingController::class, 'accountingReport']);

    /* Stage 2.5 — Tax Invoice Compliance */
    Route::get('tax-invoice-numbering', [TaxInvoiceController::class, 'numbering']);
    Route::put('tax-invoice-numbering', [TaxInvoiceController::class, 'updateNumbering']);
    Route::get('tax-invoices', [TaxInvoiceController::class, 'index']);
    Route::post('tax-invoices', [TaxInvoiceController::class, 'create']);
    Route::get('tax-invoices/{taxInvoice}', [TaxInvoiceController::class, 'show'])->whereNumber('taxInvoice');
    Route::post('tax-invoices/{taxInvoice}/validate', [TaxInvoiceController::class, 'validateInvoice'])->whereNumber('taxInvoice');
    Route::post('tax-invoices/{taxInvoice}/issue', [TaxInvoiceController::class, 'issue'])->whereNumber('taxInvoice');
    Route::get('tax-invoices/{taxInvoice}/pdf', [TaxInvoiceController::class, 'pdf'])->whereNumber('taxInvoice');
    Route::get('credit-notes', [TaxInvoiceController::class, 'credits']);
    Route::post('credit-notes', [TaxInvoiceController::class, 'createCredit']);
    Route::get('credit-notes/{creditNote}', [TaxInvoiceController::class, 'showCredit'])->whereNumber('creditNote');
    Route::get('debit-notes', [TaxInvoiceController::class, 'debits']);
    Route::post('debit-notes', [TaxInvoiceController::class, 'createDebit']);
    Route::get('debit-notes/{debitNote}', [TaxInvoiceController::class, 'showDebit'])->whereNumber('debitNote');
    Route::get('tax-invoices/{taxInvoice}/audit-trail', [TaxInvoiceController::class, 'audit'])->whereNumber('taxInvoice');

    /* Stage 2.1 — Accounting Foundation (all routes require Sanctum + RBAC in controllers) */
    Route::get('currencies', [AccountingCurrencyController::class, 'index']);
    Route::post('currencies', [AccountingCurrencyController::class, 'store']);
    Route::apiResource('company-financial-profiles', CompanyFinancialProfileController::class)->only(['index', 'store', 'show', 'update']);
    Route::apiResource('financial-years', FinancialYearController::class)->only(['index', 'store', 'show', 'update']);
    Route::post('accounting-periods/{accountingPeriod}/open', [AccountingPeriodController::class, 'open']);
    Route::post('accounting-periods/{accountingPeriod}/close', [AccountingPeriodController::class, 'close']);
    Route::apiResource('accounting-periods', AccountingPeriodController::class)->only(['index', 'store', 'show']);
    Route::get('accounting-preferences', [AccountingPreferenceController::class, 'show']);
    Route::put('accounting-preferences', [AccountingPreferenceController::class, 'update']);


    /* Stage 2.6–2.30 supporting entities and reports. Role and company-scoped auth in controllers. */
    Route::get('receivables', [Stage2ResourceController::class, 'index'])->defaults('resource', 'receivables');
    Route::post('receivables', [Stage2ResourceController::class, 'store'])->defaults('resource', 'receivables');
    Route::get('receivables/{id}', [Stage2ResourceController::class, 'show'])->whereNumber('id')->defaults('resource', 'receivables');
    Route::put('receivables/{id}', [Stage2ResourceController::class, 'update'])->whereNumber('id')->defaults('resource', 'receivables');
    Route::delete('receivables/{id}', [Stage2ResourceController::class, 'destroy'])->whereNumber('id')->defaults('resource', 'receivables');
    Route::get('customer-statements', [Stage2ResourceController::class, 'index'])->defaults('resource', 'customer-statements');
    Route::post('customer-statements', [Stage2ResourceController::class, 'store'])->defaults('resource', 'customer-statements');
    Route::get('customer-statements/{id}', [Stage2ResourceController::class, 'show'])->whereNumber('id')->defaults('resource', 'customer-statements');
    Route::put('customer-statements/{id}', [Stage2ResourceController::class, 'update'])->whereNumber('id')->defaults('resource', 'customer-statements');
    Route::delete('customer-statements/{id}', [Stage2ResourceController::class, 'destroy'])->whereNumber('id')->defaults('resource', 'customer-statements');
    Route::get('customer-allocations', [Stage2ResourceController::class, 'index'])->defaults('resource', 'customer-allocations');
    Route::post('customer-allocations', [Stage2ResourceController::class, 'store'])->defaults('resource', 'customer-allocations');
    Route::get('customer-allocations/{id}', [Stage2ResourceController::class, 'show'])->whereNumber('id')->defaults('resource', 'customer-allocations');
    Route::put('customer-allocations/{id}', [Stage2ResourceController::class, 'update'])->whereNumber('id')->defaults('resource', 'customer-allocations');
    Route::delete('customer-allocations/{id}', [Stage2ResourceController::class, 'destroy'])->whereNumber('id')->defaults('resource', 'customer-allocations');
    Route::get('payables', [Stage2ResourceController::class, 'index'])->defaults('resource', 'payables');
    Route::post('payables', [Stage2ResourceController::class, 'store'])->defaults('resource', 'payables');
    Route::get('payables/{id}', [Stage2ResourceController::class, 'show'])->whereNumber('id')->defaults('resource', 'payables');
    Route::put('payables/{id}', [Stage2ResourceController::class, 'update'])->whereNumber('id')->defaults('resource', 'payables');
    Route::delete('payables/{id}', [Stage2ResourceController::class, 'destroy'])->whereNumber('id')->defaults('resource', 'payables');
    Route::get('supplier-bills', [Stage2ResourceController::class, 'index'])->defaults('resource', 'supplier-bills');
    Route::post('supplier-bills', [Stage2ResourceController::class, 'store'])->defaults('resource', 'supplier-bills');
    Route::get('supplier-bills/{id}', [Stage2ResourceController::class, 'show'])->whereNumber('id')->defaults('resource', 'supplier-bills');
    Route::put('supplier-bills/{id}', [Stage2ResourceController::class, 'update'])->whereNumber('id')->defaults('resource', 'supplier-bills');
    Route::delete('supplier-bills/{id}', [Stage2ResourceController::class, 'destroy'])->whereNumber('id')->defaults('resource', 'supplier-bills');
    Route::get('supplier-payments', [Stage2ResourceController::class, 'index'])->defaults('resource', 'supplier-payments');
    Route::post('supplier-payments', [Stage2ResourceController::class, 'store'])->defaults('resource', 'supplier-payments');
    Route::get('supplier-payments/{id}', [Stage2ResourceController::class, 'show'])->whereNumber('id')->defaults('resource', 'supplier-payments');
    Route::put('supplier-payments/{id}', [Stage2ResourceController::class, 'update'])->whereNumber('id')->defaults('resource', 'supplier-payments');
    Route::delete('supplier-payments/{id}', [Stage2ResourceController::class, 'destroy'])->whereNumber('id')->defaults('resource', 'supplier-payments');
    Route::get('vat-codes', [Stage2ResourceController::class, 'index'])->defaults('resource', 'vat-codes');
    Route::post('vat-codes', [Stage2ResourceController::class, 'store'])->defaults('resource', 'vat-codes');
    Route::get('vat-codes/{id}', [Stage2ResourceController::class, 'show'])->whereNumber('id')->defaults('resource', 'vat-codes');
    Route::put('vat-codes/{id}', [Stage2ResourceController::class, 'update'])->whereNumber('id')->defaults('resource', 'vat-codes');
    Route::delete('vat-codes/{id}', [Stage2ResourceController::class, 'destroy'])->whereNumber('id')->defaults('resource', 'vat-codes');
    Route::get('vat-rates', [Stage2ResourceController::class, 'index'])->defaults('resource', 'vat-rates');
    Route::post('vat-rates', [Stage2ResourceController::class, 'store'])->defaults('resource', 'vat-rates');
    Route::get('vat-rates/{id}', [Stage2ResourceController::class, 'show'])->whereNumber('id')->defaults('resource', 'vat-rates');
    Route::put('vat-rates/{id}', [Stage2ResourceController::class, 'update'])->whereNumber('id')->defaults('resource', 'vat-rates');
    Route::delete('vat-rates/{id}', [Stage2ResourceController::class, 'destroy'])->whereNumber('id')->defaults('resource', 'vat-rates');
    Route::get('vat-transactions', [Stage2ResourceController::class, 'index'])->defaults('resource', 'vat-transactions');
    Route::post('vat-transactions', [Stage2ResourceController::class, 'store'])->defaults('resource', 'vat-transactions');
    Route::get('vat-transactions/{id}', [Stage2ResourceController::class, 'show'])->whereNumber('id')->defaults('resource', 'vat-transactions');
    Route::put('vat-transactions/{id}', [Stage2ResourceController::class, 'update'])->whereNumber('id')->defaults('resource', 'vat-transactions');
    Route::delete('vat-transactions/{id}', [Stage2ResourceController::class, 'destroy'])->whereNumber('id')->defaults('resource', 'vat-transactions');
    Route::get('vat-returns', [Stage2ResourceController::class, 'index'])->defaults('resource', 'vat-returns');
    Route::post('vat-returns', [Stage2ResourceController::class, 'store'])->defaults('resource', 'vat-returns');
    Route::get('vat-returns/{id}', [Stage2ResourceController::class, 'show'])->whereNumber('id')->defaults('resource', 'vat-returns');
    Route::put('vat-returns/{id}', [Stage2ResourceController::class, 'update'])->whereNumber('id')->defaults('resource', 'vat-returns');
    Route::delete('vat-returns/{id}', [Stage2ResourceController::class, 'destroy'])->whereNumber('id')->defaults('resource', 'vat-returns');
    Route::get('bank-accounts', [Stage2ResourceController::class, 'index'])->defaults('resource', 'bank-accounts');
    Route::post('bank-accounts', [Stage2ResourceController::class, 'store'])->defaults('resource', 'bank-accounts');
    Route::get('bank-accounts/{id}', [Stage2ResourceController::class, 'show'])->whereNumber('id')->defaults('resource', 'bank-accounts');
    Route::put('bank-accounts/{id}', [Stage2ResourceController::class, 'update'])->whereNumber('id')->defaults('resource', 'bank-accounts');
    Route::delete('bank-accounts/{id}', [Stage2ResourceController::class, 'destroy'])->whereNumber('id')->defaults('resource', 'bank-accounts');
    Route::get('bank-transactions', [Stage2ResourceController::class, 'index'])->defaults('resource', 'bank-transactions');
    Route::post('bank-transactions', [Stage2ResourceController::class, 'store'])->defaults('resource', 'bank-transactions');
    Route::get('bank-transactions/{id}', [Stage2ResourceController::class, 'show'])->whereNumber('id')->defaults('resource', 'bank-transactions');
    Route::put('bank-transactions/{id}', [Stage2ResourceController::class, 'update'])->whereNumber('id')->defaults('resource', 'bank-transactions');
    Route::delete('bank-transactions/{id}', [Stage2ResourceController::class, 'destroy'])->whereNumber('id')->defaults('resource', 'bank-transactions');
    Route::get('bank-reconciliations', [Stage2ResourceController::class, 'index'])->defaults('resource', 'bank-reconciliations');
    Route::post('bank-reconciliations', [Stage2ResourceController::class, 'store'])->defaults('resource', 'bank-reconciliations');
    Route::get('bank-reconciliations/{id}', [Stage2ResourceController::class, 'show'])->whereNumber('id')->defaults('resource', 'bank-reconciliations');
    Route::put('bank-reconciliations/{id}', [Stage2ResourceController::class, 'update'])->whereNumber('id')->defaults('resource', 'bank-reconciliations');
    Route::delete('bank-reconciliations/{id}', [Stage2ResourceController::class, 'destroy'])->whereNumber('id')->defaults('resource', 'bank-reconciliations');
    Route::get('cashbook', [Stage2ResourceController::class, 'index'])->defaults('resource', 'cashbook');
    Route::post('cashbook', [Stage2ResourceController::class, 'store'])->defaults('resource', 'cashbook');
    Route::get('cashbook/{id}', [Stage2ResourceController::class, 'show'])->whereNumber('id')->defaults('resource', 'cashbook');
    Route::put('cashbook/{id}', [Stage2ResourceController::class, 'update'])->whereNumber('id')->defaults('resource', 'cashbook');
    Route::delete('cashbook/{id}', [Stage2ResourceController::class, 'destroy'])->whereNumber('id')->defaults('resource', 'cashbook');
    Route::get('workshop-costs', [Stage2ResourceController::class, 'index'])->defaults('resource', 'workshop-costs');
    Route::post('workshop-costs', [Stage2ResourceController::class, 'store'])->defaults('resource', 'workshop-costs');
    Route::get('workshop-costs/{id}', [Stage2ResourceController::class, 'show'])->whereNumber('id')->defaults('resource', 'workshop-costs');
    Route::put('workshop-costs/{id}', [Stage2ResourceController::class, 'update'])->whereNumber('id')->defaults('resource', 'workshop-costs');
    Route::delete('workshop-costs/{id}', [Stage2ResourceController::class, 'destroy'])->whereNumber('id')->defaults('resource', 'workshop-costs');
    Route::get('workshop-jobs', [Stage2ResourceController::class, 'index'])->defaults('resource', 'workshop-jobs');
    Route::post('workshop-jobs', [Stage2ResourceController::class, 'store'])->defaults('resource', 'workshop-jobs');
    Route::get('workshop-jobs/{id}', [Stage2ResourceController::class, 'show'])->whereNumber('id')->defaults('resource', 'workshop-jobs');
    Route::put('workshop-jobs/{id}', [Stage2ResourceController::class, 'update'])->whereNumber('id')->defaults('resource', 'workshop-jobs');
    Route::delete('workshop-jobs/{id}', [Stage2ResourceController::class, 'destroy'])->whereNumber('id')->defaults('resource', 'workshop-jobs');
    Route::get('fixed-assets', [Stage2ResourceController::class, 'index'])->defaults('resource', 'fixed-assets');
    Route::post('fixed-assets', [Stage2ResourceController::class, 'store'])->defaults('resource', 'fixed-assets');
    Route::get('fixed-assets/{id}', [Stage2ResourceController::class, 'show'])->whereNumber('id')->defaults('resource', 'fixed-assets');
    Route::put('fixed-assets/{id}', [Stage2ResourceController::class, 'update'])->whereNumber('id')->defaults('resource', 'fixed-assets');
    Route::delete('fixed-assets/{id}', [Stage2ResourceController::class, 'destroy'])->whereNumber('id')->defaults('resource', 'fixed-assets');
    Route::get('depreciation', [Stage2ResourceController::class, 'index'])->defaults('resource', 'depreciation');
    Route::post('depreciation', [Stage2ResourceController::class, 'store'])->defaults('resource', 'depreciation');
    Route::get('depreciation/{id}', [Stage2ResourceController::class, 'show'])->whereNumber('id')->defaults('resource', 'depreciation');
    Route::put('depreciation/{id}', [Stage2ResourceController::class, 'update'])->whereNumber('id')->defaults('resource', 'depreciation');
    Route::delete('depreciation/{id}', [Stage2ResourceController::class, 'destroy'])->whereNumber('id')->defaults('resource', 'depreciation');
    Route::get('asset-disposals', [Stage2ResourceController::class, 'index'])->defaults('resource', 'asset-disposals');
    Route::post('asset-disposals', [Stage2ResourceController::class, 'store'])->defaults('resource', 'asset-disposals');
    Route::get('asset-disposals/{id}', [Stage2ResourceController::class, 'show'])->whereNumber('id')->defaults('resource', 'asset-disposals');
    Route::put('asset-disposals/{id}', [Stage2ResourceController::class, 'update'])->whereNumber('id')->defaults('resource', 'asset-disposals');
    Route::delete('asset-disposals/{id}', [Stage2ResourceController::class, 'destroy'])->whereNumber('id')->defaults('resource', 'asset-disposals');
    Route::get('cost-centres', [Stage2ResourceController::class, 'index'])->defaults('resource', 'cost-centres');
    Route::post('cost-centres', [Stage2ResourceController::class, 'store'])->defaults('resource', 'cost-centres');
    Route::get('cost-centres/{id}', [Stage2ResourceController::class, 'show'])->whereNumber('id')->defaults('resource', 'cost-centres');
    Route::put('cost-centres/{id}', [Stage2ResourceController::class, 'update'])->whereNumber('id')->defaults('resource', 'cost-centres');
    Route::delete('cost-centres/{id}', [Stage2ResourceController::class, 'destroy'])->whereNumber('id')->defaults('resource', 'cost-centres');
    Route::get('profit-centres', [Stage2ResourceController::class, 'index'])->defaults('resource', 'profit-centres');
    Route::post('profit-centres', [Stage2ResourceController::class, 'store'])->defaults('resource', 'profit-centres');
    Route::get('profit-centres/{id}', [Stage2ResourceController::class, 'show'])->whereNumber('id')->defaults('resource', 'profit-centres');
    Route::put('profit-centres/{id}', [Stage2ResourceController::class, 'update'])->whereNumber('id')->defaults('resource', 'profit-centres');
    Route::delete('profit-centres/{id}', [Stage2ResourceController::class, 'destroy'])->whereNumber('id')->defaults('resource', 'profit-centres');
    Route::get('year-end', [Stage2ResourceController::class, 'index'])->defaults('resource', 'year-end');
    Route::post('year-end', [Stage2ResourceController::class, 'store'])->defaults('resource', 'year-end');
    Route::get('year-end/{id}', [Stage2ResourceController::class, 'show'])->whereNumber('id')->defaults('resource', 'year-end');
    Route::put('year-end/{id}', [Stage2ResourceController::class, 'update'])->whereNumber('id')->defaults('resource', 'year-end');
    Route::delete('year-end/{id}', [Stage2ResourceController::class, 'destroy'])->whereNumber('id')->defaults('resource', 'year-end');
    Route::get('closing-entries', [Stage2ResourceController::class, 'index'])->defaults('resource', 'closing-entries');
    Route::post('closing-entries', [Stage2ResourceController::class, 'store'])->defaults('resource', 'closing-entries');
    Route::get('closing-entries/{id}', [Stage2ResourceController::class, 'show'])->whereNumber('id')->defaults('resource', 'closing-entries');
    Route::put('closing-entries/{id}', [Stage2ResourceController::class, 'update'])->whereNumber('id')->defaults('resource', 'closing-entries');
    Route::delete('closing-entries/{id}', [Stage2ResourceController::class, 'destroy'])->whereNumber('id')->defaults('resource', 'closing-entries');
    Route::get('opening-balances', [Stage2ResourceController::class, 'index'])->defaults('resource', 'opening-balances');
    Route::post('opening-balances', [Stage2ResourceController::class, 'store'])->defaults('resource', 'opening-balances');
    Route::get('opening-balances/{id}', [Stage2ResourceController::class, 'show'])->whereNumber('id')->defaults('resource', 'opening-balances');
    Route::put('opening-balances/{id}', [Stage2ResourceController::class, 'update'])->whereNumber('id')->defaults('resource', 'opening-balances');
    Route::delete('opening-balances/{id}', [Stage2ResourceController::class, 'destroy'])->whereNumber('id')->defaults('resource', 'opening-balances');
    Route::get('budgets', [Stage2ResourceController::class, 'index'])->defaults('resource', 'budgets');
    Route::post('budgets', [Stage2ResourceController::class, 'store'])->defaults('resource', 'budgets');
    Route::get('budgets/{id}', [Stage2ResourceController::class, 'show'])->whereNumber('id')->defaults('resource', 'budgets');
    Route::put('budgets/{id}', [Stage2ResourceController::class, 'update'])->whereNumber('id')->defaults('resource', 'budgets');
    Route::delete('budgets/{id}', [Stage2ResourceController::class, 'destroy'])->whereNumber('id')->defaults('resource', 'budgets');
    Route::get('forecasts', [Stage2ResourceController::class, 'index'])->defaults('resource', 'forecasts');
    Route::post('forecasts', [Stage2ResourceController::class, 'store'])->defaults('resource', 'forecasts');
    Route::get('forecasts/{id}', [Stage2ResourceController::class, 'show'])->whereNumber('id')->defaults('resource', 'forecasts');
    Route::put('forecasts/{id}', [Stage2ResourceController::class, 'update'])->whereNumber('id')->defaults('resource', 'forecasts');
    Route::delete('forecasts/{id}', [Stage2ResourceController::class, 'destroy'])->whereNumber('id')->defaults('resource', 'forecasts');
    Route::get('compliance-checks', [Stage2ResourceController::class, 'index'])->defaults('resource', 'compliance-checks');
    Route::post('compliance-checks', [Stage2ResourceController::class, 'store'])->defaults('resource', 'compliance-checks');
    Route::get('compliance-checks/{id}', [Stage2ResourceController::class, 'show'])->whereNumber('id')->defaults('resource', 'compliance-checks');
    Route::put('compliance-checks/{id}', [Stage2ResourceController::class, 'update'])->whereNumber('id')->defaults('resource', 'compliance-checks');
    Route::delete('compliance-checks/{id}', [Stage2ResourceController::class, 'destroy'])->whereNumber('id')->defaults('resource', 'compliance-checks');
    Route::get('tax-configurations', [Stage2ResourceController::class, 'index'])->defaults('resource', 'tax-configurations');
    Route::post('tax-configurations', [Stage2ResourceController::class, 'store'])->defaults('resource', 'tax-configurations');
    Route::get('tax-configurations/{id}', [Stage2ResourceController::class, 'show'])->whereNumber('id')->defaults('resource', 'tax-configurations');
    Route::put('tax-configurations/{id}', [Stage2ResourceController::class, 'update'])->whereNumber('id')->defaults('resource', 'tax-configurations');
    Route::delete('tax-configurations/{id}', [Stage2ResourceController::class, 'destroy'])->whereNumber('id')->defaults('resource', 'tax-configurations');
    Route::get('payroll-imports', [Stage2ResourceController::class, 'index'])->defaults('resource', 'payroll-imports');
    Route::post('payroll-imports', [Stage2ResourceController::class, 'store'])->defaults('resource', 'payroll-imports');
    Route::get('payroll-imports/{id}', [Stage2ResourceController::class, 'show'])->whereNumber('id')->defaults('resource', 'payroll-imports');
    Route::put('payroll-imports/{id}', [Stage2ResourceController::class, 'update'])->whereNumber('id')->defaults('resource', 'payroll-imports');
    Route::delete('payroll-imports/{id}', [Stage2ResourceController::class, 'destroy'])->whereNumber('id')->defaults('resource', 'payroll-imports');
    Route::get('payroll-journals', [Stage2ResourceController::class, 'index'])->defaults('resource', 'payroll-journals');
    Route::post('payroll-journals', [Stage2ResourceController::class, 'store'])->defaults('resource', 'payroll-journals');
    Route::get('payroll-journals/{id}', [Stage2ResourceController::class, 'show'])->whereNumber('id')->defaults('resource', 'payroll-journals');
    Route::put('payroll-journals/{id}', [Stage2ResourceController::class, 'update'])->whereNumber('id')->defaults('resource', 'payroll-journals');
    Route::delete('payroll-journals/{id}', [Stage2ResourceController::class, 'destroy'])->whereNumber('id')->defaults('resource', 'payroll-journals');
    Route::get('payroll-reconciliations', [Stage2ResourceController::class, 'index'])->defaults('resource', 'payroll-reconciliations');
    Route::post('payroll-reconciliations', [Stage2ResourceController::class, 'store'])->defaults('resource', 'payroll-reconciliations');
    Route::get('payroll-reconciliations/{id}', [Stage2ResourceController::class, 'show'])->whereNumber('id')->defaults('resource', 'payroll-reconciliations');
    Route::put('payroll-reconciliations/{id}', [Stage2ResourceController::class, 'update'])->whereNumber('id')->defaults('resource', 'payroll-reconciliations');
    Route::delete('payroll-reconciliations/{id}', [Stage2ResourceController::class, 'destroy'])->whereNumber('id')->defaults('resource', 'payroll-reconciliations');
    Route::get('accounting-settings', [Stage2ResourceController::class, 'index'])->defaults('resource', 'accounting-settings');
    Route::post('accounting-settings', [Stage2ResourceController::class, 'store'])->defaults('resource', 'accounting-settings');
    Route::get('accounting-settings/{id}', [Stage2ResourceController::class, 'show'])->whereNumber('id')->defaults('resource', 'accounting-settings');
    Route::put('accounting-settings/{id}', [Stage2ResourceController::class, 'update'])->whereNumber('id')->defaults('resource', 'accounting-settings');
    Route::delete('accounting-settings/{id}', [Stage2ResourceController::class, 'destroy'])->whereNumber('id')->defaults('resource', 'accounting-settings');
    Route::get('accounting-permissions', [Stage2ResourceController::class, 'index'])->defaults('resource', 'accounting-permissions');
    Route::post('accounting-permissions', [Stage2ResourceController::class, 'store'])->defaults('resource', 'accounting-permissions');
    Route::get('accounting-permissions/{id}', [Stage2ResourceController::class, 'show'])->whereNumber('id')->defaults('resource', 'accounting-permissions');
    Route::put('accounting-permissions/{id}', [Stage2ResourceController::class, 'update'])->whereNumber('id')->defaults('resource', 'accounting-permissions');
    Route::delete('accounting-permissions/{id}', [Stage2ResourceController::class, 'destroy'])->whereNumber('id')->defaults('resource', 'accounting-permissions');
    Route::get('accounting-locks', [Stage2ResourceController::class, 'index'])->defaults('resource', 'accounting-locks');
    Route::post('accounting-locks', [Stage2ResourceController::class, 'store'])->defaults('resource', 'accounting-locks');
    Route::get('accounting-locks/{id}', [Stage2ResourceController::class, 'show'])->whereNumber('id')->defaults('resource', 'accounting-locks');
    Route::put('accounting-locks/{id}', [Stage2ResourceController::class, 'update'])->whereNumber('id')->defaults('resource', 'accounting-locks');
    Route::delete('accounting-locks/{id}', [Stage2ResourceController::class, 'destroy'])->whereNumber('id')->defaults('resource', 'accounting-locks');
    Route::get('customer-contacts', [Stage2ResourceController::class, 'index'])->defaults('resource', 'customer-contacts');
    Route::post('customer-contacts', [Stage2ResourceController::class, 'store'])->defaults('resource', 'customer-contacts');
    Route::get('customer-contacts/{id}', [Stage2ResourceController::class, 'show'])->whereNumber('id')->defaults('resource', 'customer-contacts');
    Route::put('customer-contacts/{id}', [Stage2ResourceController::class, 'update'])->whereNumber('id')->defaults('resource', 'customer-contacts');
    Route::delete('customer-contacts/{id}', [Stage2ResourceController::class, 'destroy'])->whereNumber('id')->defaults('resource', 'customer-contacts');
    Route::get('customer-delivery-addresses', [Stage2ResourceController::class, 'index'])->defaults('resource', 'customer-delivery-addresses');
    Route::post('customer-delivery-addresses', [Stage2ResourceController::class, 'store'])->defaults('resource', 'customer-delivery-addresses');
    Route::get('customer-delivery-addresses/{id}', [Stage2ResourceController::class, 'show'])->whereNumber('id')->defaults('resource', 'customer-delivery-addresses');
    Route::put('customer-delivery-addresses/{id}', [Stage2ResourceController::class, 'update'])->whereNumber('id')->defaults('resource', 'customer-delivery-addresses');
    Route::delete('customer-delivery-addresses/{id}', [Stage2ResourceController::class, 'destroy'])->whereNumber('id')->defaults('resource', 'customer-delivery-addresses');
    Route::get('quotations', [Stage2ResourceController::class, 'index'])->defaults('resource', 'quotations');
    Route::post('quotations', [Stage2ResourceController::class, 'store'])->defaults('resource', 'quotations');
    Route::get('quotations/{id}', [Stage2ResourceController::class, 'show'])->whereNumber('id')->defaults('resource', 'quotations');
    Route::put('quotations/{id}', [Stage2ResourceController::class, 'update'])->whereNumber('id')->defaults('resource', 'quotations');
    Route::delete('quotations/{id}', [Stage2ResourceController::class, 'destroy'])->whereNumber('id')->defaults('resource', 'quotations');
    Route::get('customer-journeys', [Stage2ResourceController::class, 'index'])->defaults('resource', 'customer-journeys');
    Route::post('customer-journeys', [Stage2ResourceController::class, 'store'])->defaults('resource', 'customer-journeys');
    Route::get('customer-journeys/{id}', [Stage2ResourceController::class, 'show'])->whereNumber('id')->defaults('resource', 'customer-journeys');
    Route::put('customer-journeys/{id}', [Stage2ResourceController::class, 'update'])->whereNumber('id')->defaults('resource', 'customer-journeys');
    Route::delete('customer-journeys/{id}', [Stage2ResourceController::class, 'destroy'])->whereNumber('id')->defaults('resource', 'customer-journeys');
    Route::get('customer-interactions', [Stage2ResourceController::class, 'index'])->defaults('resource', 'customer-interactions');
    Route::post('customer-interactions', [Stage2ResourceController::class, 'store'])->defaults('resource', 'customer-interactions');
    Route::get('customer-interactions/{id}', [Stage2ResourceController::class, 'show'])->whereNumber('id')->defaults('resource', 'customer-interactions');
    Route::put('customer-interactions/{id}', [Stage2ResourceController::class, 'update'])->whereNumber('id')->defaults('resource', 'customer-interactions');
    Route::delete('customer-interactions/{id}', [Stage2ResourceController::class, 'destroy'])->whereNumber('id')->defaults('resource', 'customer-interactions');
    Route::get('invoices', [Stage2ResourceController::class, 'index'])->defaults('resource', 'invoices');
    Route::post('invoices', [Stage2ResourceController::class, 'store'])->defaults('resource', 'invoices');
    Route::get('invoices/{id}', [Stage2ResourceController::class, 'show'])->whereNumber('id')->defaults('resource', 'invoices');
    Route::put('invoices/{id}', [Stage2ResourceController::class, 'update'])->whereNumber('id')->defaults('resource', 'invoices');
    Route::delete('invoices/{id}', [Stage2ResourceController::class, 'destroy'])->whereNumber('id')->defaults('resource', 'invoices');
    Route::get('payment-allocations', [Stage2ResourceController::class, 'index'])->defaults('resource', 'payment-allocations');
    Route::post('payment-allocations', [Stage2ResourceController::class, 'store'])->defaults('resource', 'payment-allocations');
    Route::get('payment-allocations/{id}', [Stage2ResourceController::class, 'show'])->whereNumber('id')->defaults('resource', 'payment-allocations');
    Route::put('payment-allocations/{id}', [Stage2ResourceController::class, 'update'])->whereNumber('id')->defaults('resource', 'payment-allocations');
    Route::delete('payment-allocations/{id}', [Stage2ResourceController::class, 'destroy'])->whereNumber('id')->defaults('resource', 'payment-allocations');
    Route::get('payment-reconciliations', [Stage2ResourceController::class, 'index'])->defaults('resource', 'payment-reconciliations');
    Route::post('payment-reconciliations', [Stage2ResourceController::class, 'store'])->defaults('resource', 'payment-reconciliations');
    Route::get('payment-reconciliations/{id}', [Stage2ResourceController::class, 'show'])->whereNumber('id')->defaults('resource', 'payment-reconciliations');
    Route::put('payment-reconciliations/{id}', [Stage2ResourceController::class, 'update'])->whereNumber('id')->defaults('resource', 'payment-reconciliations');
    Route::delete('payment-reconciliations/{id}', [Stage2ResourceController::class, 'destroy'])->whereNumber('id')->defaults('resource', 'payment-reconciliations');
    Route::get('sales-orders', [Stage2ResourceController::class, 'index'])->defaults('resource', 'sales-orders');
    Route::post('sales-orders', [Stage2ResourceController::class, 'store'])->defaults('resource', 'sales-orders');
    Route::get('sales-orders/{id}', [Stage2ResourceController::class, 'show'])->whereNumber('id')->defaults('resource', 'sales-orders');
    Route::put('sales-orders/{id}', [Stage2ResourceController::class, 'update'])->whereNumber('id')->defaults('resource', 'sales-orders');
    Route::delete('sales-orders/{id}', [Stage2ResourceController::class, 'destroy'])->whereNumber('id')->defaults('resource', 'sales-orders');
    Route::get('accounting-audits', [Stage2ReportController::class, 'show'])->defaults('report', 'accounting-audits');
    Route::get('audit-logs', [Stage2ReportController::class, 'show'])->defaults('report', 'audit-logs');
    Route::get('budget-variances', [Stage2ReportController::class, 'show'])->defaults('report', 'budget-variances');
    Route::get('customer-activity', [Stage2ReportController::class, 'show'])->defaults('report', 'customer-activity');
    Route::get('customer-aging', [Stage2ReportController::class, 'show'])->defaults('report', 'customer-aging');
    Route::get('customer-history', [Stage2ReportController::class, 'show'])->defaults('report', 'customer-history');
    Route::get('dashboard/accounting', [Stage2ReportController::class, 'show'])->defaults('report', 'dashboard/accounting');
    Route::get('dashboard/cash-flow', [Stage2ReportController::class, 'show'])->defaults('report', 'dashboard/cash-flow');
    Route::get('dashboard/receivables', [Stage2ReportController::class, 'show'])->defaults('report', 'dashboard/receivables');
    Route::get('income-tax-calculations', [Stage2ReportController::class, 'show'])->defaults('report', 'income-tax-calculations');
    Route::get('profitability', [Stage2ReportController::class, 'show'])->defaults('report', 'profitability');
    Route::get('reports/balance-sheet', [Stage2ReportController::class, 'show'])->defaults('report', 'reports/balance-sheet');
    Route::get('reports/cash-flow', [Stage2ReportController::class, 'show'])->defaults('report', 'reports/cash-flow');
    Route::get('reports/customers', [Stage2ReportController::class, 'show'])->defaults('report', 'reports/customers');
    Route::get('reports/payments', [Stage2ReportController::class, 'show'])->defaults('report', 'reports/payments');
    Route::get('reports/profit-loss', [Stage2ReportController::class, 'show'])->defaults('report', 'reports/profit-loss');
    Route::get('reports/sales', [Stage2ReportController::class, 'show'])->defaults('report', 'reports/sales');
    Route::get('supplier-aging', [Stage2ReportController::class, 'show'])->defaults('report', 'supplier-aging');
    Route::get('tax-reports', [Stage2ReportController::class, 'show'])->defaults('report', 'tax-reports');
    Route::get('workshop-profitability', [Stage2ReportController::class, 'show'])->defaults('report', 'workshop-profitability');
    Route::post('quotations/{id}/approve', [Stage2WorkflowController::class, 'action'])->whereNumber('id')->defaults('resource', 'quotations')->defaults('action', 'approve');
    Route::post('quotations/{id}/convert-to-order', [Stage2WorkflowController::class, 'action'])->whereNumber('id')->defaults('resource', 'quotations')->defaults('action', 'convert-to-order');
    Route::post('sales-orders/{id}/confirm', [Stage2WorkflowController::class, 'action'])->whereNumber('id')->defaults('resource', 'sales-orders')->defaults('action', 'confirm');
    Route::post('sales-orders/{id}/fulfil', [Stage2WorkflowController::class, 'action'])->whereNumber('id')->defaults('resource', 'sales-orders')->defaults('action', 'fulfil');
    Route::post('invoices/{id}/issue', [Stage2WorkflowController::class, 'action'])->whereNumber('id')->defaults('resource', 'invoices')->defaults('action', 'issue');
    Route::post('invoices/{id}/send', [Stage2WorkflowController::class, 'action'])->whereNumber('id')->defaults('resource', 'invoices')->defaults('action', 'send');
    Route::post('supplier-bills/{id}/approve', [Stage2WorkflowController::class, 'action'])->whereNumber('id')->defaults('resource', 'supplier-bills')->defaults('action', 'approve');
    Route::post('supplier-bills/{id}/post', [Stage2WorkflowController::class, 'action'])->whereNumber('id')->defaults('resource', 'supplier-bills')->defaults('action', 'post');
    Route::post('supplier-payments/{id}/approve', [Stage2WorkflowController::class, 'action'])->whereNumber('id')->defaults('resource', 'supplier-payments')->defaults('action', 'approve');
    Route::post('supplier-payments/{id}/post', [Stage2WorkflowController::class, 'action'])->whereNumber('id')->defaults('resource', 'supplier-payments')->defaults('action', 'post');
    Route::post('bank-reconciliations/{id}/reconcile', [Stage2WorkflowController::class, 'action'])->whereNumber('id')->defaults('resource', 'bank-reconciliations')->defaults('action', 'reconcile');
    Route::post('year-end/{id}/close', [Stage2WorkflowController::class, 'action'])->whereNumber('id')->defaults('resource', 'year-end')->defaults('action', 'close');
    Route::post('closing-entries/{id}/post', [Stage2WorkflowController::class, 'action'])->whereNumber('id')->defaults('resource', 'closing-entries')->defaults('action', 'post');
    Route::post('opening-balances/{id}/post', [Stage2WorkflowController::class, 'action'])->whereNumber('id')->defaults('resource', 'opening-balances')->defaults('action', 'post');
    Route::post('payroll-journals/{id}/post', [Stage2WorkflowController::class, 'action'])->whereNumber('id')->defaults('resource', 'payroll-journals')->defaults('action', 'post');
    Route::post('payment-reconciliations/{id}/reconcile', [Stage2WorkflowController::class, 'action'])->whereNumber('id')->defaults('resource', 'payment-reconciliations')->defaults('action', 'reconcile');
    Route::post('fixed-assets/{id}/depreciate', [Stage2WorkflowController::class, 'action'])->whereNumber('id')->defaults('resource', 'fixed-assets')->defaults('action', 'depreciate');
    Route::post('credit-notes/{creditNote}/approve', [\App\Http\Controllers\Api\Stage2CreditNoteController::class, 'approve'])->whereNumber('creditNote');
    Route::post('credit-notes/{creditNote}/post', [\App\Http\Controllers\Api\Stage2CreditNoteController::class, 'post'])->whereNumber('creditNote');
});
