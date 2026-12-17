<?php

use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Hardware Owner App
|--------------------------------------------------------------------------
| Single-shop operational app. No public website / SaaS platform admin
| (businesses, payments, support tickets, plans, etc.).
*/

Route::match(['get', 'post'], '/locale/{locale}', [App\Http\Controllers\LocaleController::class, 'switch'])->name('locale.switch');

Route::get('/', function () {
    return Auth::check() ? redirect('/home') : redirect()->route('login');
})->name('home.redirect');

// Authentication Routes
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login']);
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

Route::get('/home', [App\Http\Controllers\HomeController::class, 'index'])->middleware(['auth', 'check.user.active']);
Route::get('/home/stats', [App\Http\Controllers\HomeController::class, 'stats'])->middleware(['auth', 'check.user.active'])->name('home.stats');

Route::middleware(['auth', 'check.user.active'])->group(function () {
    Route::get('/profile', [App\Http\Controllers\ProfileController::class, 'show'])->name('profile.show');
    Route::get('/global-search', App\Http\Controllers\GlobalSearchController::class)->name('global-search');
    Route::post('/profile', [App\Http\Controllers\ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/password', [App\Http\Controllers\ProfileController::class, 'updatePassword'])->name('profile.update-password');
    Route::get('/activity-log', [App\Http\Controllers\BusinessAuditLogController::class, 'index'])->name('business.activity-log');
    Route::post('/setup/shop', [App\Http\Controllers\ShopSetupController::class, 'store'])->name('setup.shop');
});


// Tenant Routes (Authenticated & Subscribed)
Route::middleware(['auth', 'check.user.active', 'check.subscription'])->group(function () {
    Route::get('/subscription/upgrade', [App\Http\Controllers\SubscriptionController::class, 'upgrade'])->name('subscription.upgrade');

    Route::middleware('check.plan.feature')->group(function () {

    Route::middleware('check.business.retail')->group(function () {
    // Items Management
    Route::get('/price-list', [App\Http\Controllers\PriceListController::class, 'index'])->name('price-list.index');

    Route::get('/items/stock', [App\Http\Controllers\ItemController::class, 'stock'])->name('items.stock');
    Route::get('/items/stock/export/pdf', [App\Http\Controllers\ItemController::class, 'exportStockPdf'])->name('items.stock.export.pdf');
    Route::get('/items/stock/export/excel', [App\Http\Controllers\ItemController::class, 'exportStockExcel'])->name('items.stock.export.excel');
    Route::get('/items/check-name', [App\Http\Controllers\ItemController::class, 'checkName'])->name('items.check-name');
    Route::get('/items/barcodes', [App\Http\Controllers\ItemController::class, 'barcodesIndex'])->name('items.barcodes.index');
    Route::get('/items/barcodes/print-bulk', [App\Http\Controllers\ItemController::class, 'printBarcodesBulk'])->name('items.barcodes.print-bulk');
    Route::get('/items/{item}/barcodes/print', [App\Http\Controllers\ItemController::class, 'printBarcodes'])->name('items.barcodes.print');
    Route::get('/items/{item}/history', [App\Http\Controllers\ItemController::class, 'history'])->name('items.history');
    Route::resource('/items', App\Http\Controllers\ItemController::class);
    
    // Category & Packaging Registration
    Route::get('/categories', [App\Http\Controllers\CategoryController::class, 'index'])->name('categories.index');
    Route::delete('/categories/clear-all', [App\Http\Controllers\CategoryController::class, 'clearAll'])->name('categories.clear-all');
    Route::post('/categories', [App\Http\Controllers\CategoryController::class, 'store'])->name('categories.store');
    Route::put('/categories/{category}', [App\Http\Controllers\CategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{category}', [App\Http\Controllers\CategoryController::class, 'destroy'])->name('categories.destroy');
    Route::post('/categories/import-templates', [App\Http\Controllers\CategoryController::class, 'importTemplates'])->name('categories.import-templates');

    Route::get('/packagings', [App\Http\Controllers\PackagingController::class, 'index'])->name('packagings.index');
    Route::delete('/packagings/clear-all', [App\Http\Controllers\PackagingController::class, 'clearAll'])->name('packagings.clear-all');
    Route::post('/packagings', [App\Http\Controllers\PackagingController::class, 'store'])->name('packagings.store');
    Route::put('/packagings/{packaging}', [App\Http\Controllers\PackagingController::class, 'update'])->name('packagings.update');
    Route::delete('/packagings/{packaging}', [App\Http\Controllers\PackagingController::class, 'destroy'])->name('packagings.destroy');
    Route::post('/packagings/import-templates', [App\Http\Controllers\PackagingController::class, 'importTemplates'])->name('packagings.import-templates');

    // Receiving Routes
    Route::get('/receivings', [App\Http\Controllers\ReceivingController::class, 'index'])->name('receivings.index');
    Route::get('/receivings/export/pdf', [App\Http\Controllers\ReceivingController::class, 'exportPdf'])->name('receivings.export.pdf');
    Route::get('/receivings/export/excel', [App\Http\Controllers\ReceivingController::class, 'exportExcel'])->name('receivings.export.excel');
    Route::get('/receivings/create', [App\Http\Controllers\ReceivingController::class, 'create'])->name('receivings.create');
    Route::post('/receivings', [App\Http\Controllers\ReceivingController::class, 'store'])->name('receivings.store');
    Route::get('/receivings/{receiving}/export/pdf', [App\Http\Controllers\ReceivingController::class, 'exportShowPdf'])->name('receivings.show.export.pdf');
    Route::get('/receivings/{receiving}', [App\Http\Controllers\ReceivingController::class, 'show'])->name('receivings.show');
    Route::post('/receivings/{receiving}/cancel', [App\Http\Controllers\ReceivingController::class, 'cancel'])->name('receivings.cancel');

    Route::get('/branch-transfers', [App\Http\Controllers\BranchTransferController::class, 'index'])->name('branch-transfers.index');
    Route::get('/branch-transfers/create', [App\Http\Controllers\BranchTransferController::class, 'create'])->name('branch-transfers.create');
    Route::post('/branch-transfers', [App\Http\Controllers\BranchTransferController::class, 'store'])->name('branch-transfers.store');
    Route::get('/branch-transfers/{branchTransfer}', [App\Http\Controllers\BranchTransferController::class, 'show'])->name('branch-transfers.show');
    Route::post('/branch-transfers/{branchTransfer}/receive', [App\Http\Controllers\BranchTransferController::class, 'receive'])->name('branch-transfers.receive');
    Route::post('/branch-transfers/{branchTransfer}/cancel', [App\Http\Controllers\BranchTransferController::class, 'cancel'])->name('branch-transfers.cancel');

    // Stock losses (lost / damaged / destroyed)
    Route::get('/stock-losses', [App\Http\Controllers\StockLossController::class, 'index'])->name('stock-losses.index');
    Route::get('/stock-losses/create', [App\Http\Controllers\StockLossController::class, 'create'])->name('stock-losses.create');
    Route::post('/stock-losses', [App\Http\Controllers\StockLossController::class, 'store'])->name('stock-losses.store');
    Route::get('/stock-losses/{stockLoss}', [App\Http\Controllers\StockLossController::class, 'show'])->name('stock-losses.show');
    Route::post('/stock-losses/{stockLoss}/cancel', [App\Http\Controllers\StockLossController::class, 'cancel'])->name('stock-losses.cancel');

    Route::get('/stock-adjustments', [App\Http\Controllers\StockAdjustmentController::class, 'index'])->name('stock-adjustments.index');
    Route::post('/stock-adjustments', [App\Http\Controllers\StockAdjustmentController::class, 'store'])->name('stock-adjustments.store');
    Route::get('/stock-adjustments/{stockAdjustment}', [App\Http\Controllers\StockAdjustmentController::class, 'show'])->name('stock-adjustments.show');
    Route::post('/stock-adjustments/{stockAdjustment}/cancel', [App\Http\Controllers\StockAdjustmentController::class, 'cancel'])->name('stock-adjustments.cancel');
    });

    // Notes & reminders
    Route::get('/notes', [App\Http\Controllers\BusinessNoteController::class, 'index'])->name('notes.index');
    Route::post('/notes', [App\Http\Controllers\BusinessNoteController::class, 'store'])->name('notes.store');
    Route::put('/notes/{note}', [App\Http\Controllers\BusinessNoteController::class, 'update'])->name('notes.update');
    Route::delete('/notes/{note}', [App\Http\Controllers\BusinessNoteController::class, 'destroy'])->name('notes.destroy');
    Route::post('/notes/{note}/complete', [App\Http\Controllers\BusinessNoteController::class, 'complete'])->name('notes.complete');

    // Sales / POS Routes
    Route::get('/debts/history', [App\Http\Controllers\DebtController::class, 'history'])->name('debts.history');
    Route::get('/debts', [App\Http\Controllers\DebtController::class, 'index'])->name('debts.index');
    Route::get('/invoices', [App\Http\Controllers\InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('/invoices/create', [App\Http\Controllers\InvoiceController::class, 'create'])->name('invoices.create');
    Route::post('/invoices', [App\Http\Controllers\InvoiceController::class, 'store'])->name('invoices.store');
    Route::get('/invoices/{invoice}', [App\Http\Controllers\InvoiceController::class, 'show'])->name('invoices.show');
    Route::get('/live-sales', [App\Http\Controllers\LiveSalesController::class, 'index'])->name('live-sales.index');

    // Unified POS ΓÇö retail products and/or services (no separate /service-pos screen)
    Route::resource('/sales', App\Http\Controllers\SaleController::class);
    Route::post('/sales/{sale}/pay', [App\Http\Controllers\SaleController::class, 'pay'])->name('sales.pay');
    Route::get('/cashier/queue', [App\Http\Controllers\CashierController::class, 'queue'])->name('cashier.queue');
    Route::post('/cashier/orders/{sale}/lock', [App\Http\Controllers\CashierController::class, 'lock'])->name('cashier.lock');
    Route::delete('/cashier/orders/{sale}/lock', [App\Http\Controllers\CashierController::class, 'unlock'])->name('cashier.unlock');    Route::post('/sales/{sale}/cancel', [App\Http\Controllers\SaleController::class, 'cancel'])->name('sales.cancel');

    // Sales Shifts
    Route::get('/shifts', [App\Http\Controllers\ShiftController::class, 'index'])->name('shifts.index');
    Route::get('/shifts/stock-shortages', [App\Http\Controllers\ShiftController::class, 'variances'])->name('stock-shortages.index');
    Route::post('/shifts/stock-shortages/{check}/verify', [App\Http\Controllers\ShiftController::class, 'verifyShortage'])->name('stock-shortages.verify');
    Route::post('/shifts/stock-shortages/{check}/revert', [App\Http\Controllers\ShiftController::class, 'revertShortageDecision'])->name('stock-shortages.revert');
    Route::get('/shifts/open', [App\Http\Controllers\ShiftController::class, 'create'])->name('shifts.create');
    Route::post('/shifts', [App\Http\Controllers\ShiftController::class, 'store'])->name('shifts.store');
    Route::get('/shifts/{shift}', [App\Http\Controllers\ShiftController::class, 'show'])->name('shifts.show');
    Route::get('/shifts/{shift}/close', [App\Http\Controllers\ShiftController::class, 'closeForm'])->name('shifts.close');
    Route::post('/shifts/{shift}/close', [App\Http\Controllers\ShiftController::class, 'close'])->name('shifts.close.store');

    // Day Closing
    Route::get('/money-shorts', [App\Http\Controllers\MoneyShortController::class, 'index'])->name('money-shorts.index');
    Route::post('/money-shorts/{dayClosing}/pay', [App\Http\Controllers\MoneyShortController::class, 'recordPayment'])->name('money-shorts.pay');
    Route::post('/money-shorts/{dayClosing}/salary-deduction', [App\Http\Controllers\MoneyShortController::class, 'recordSalaryDeduction'])->name('money-shorts.salary-deduction');
    Route::delete('/money-shorts/settlements/{settlement}', [App\Http\Controllers\MoneyShortController::class, 'undoSettlement'])->name('money-shorts.undo');
    Route::get('/day-closing/history', [App\Http\Controllers\DayClosingController::class, 'history'])->name('day-closing.history');
    Route::get('/day-closing/{dayClosing}', [App\Http\Controllers\DayClosingController::class, 'show'])->name('day-closing.show');
    Route::get('/day-closing', [App\Http\Controllers\DayClosingController::class, 'index'])->name('day-closing.index');
    Route::post('/day-closing', [App\Http\Controllers\DayClosingController::class, 'store'])->name('day-closing.store');
    Route::post('/day-closing/draft-expenses', [App\Http\Controllers\DayClosingController::class, 'syncDraftExpenses'])->name('day-closing.draft-expenses');
    Route::post('/day-closing/post-owner-sales', [App\Http\Controllers\DayClosingController::class, 'postOwnerDirectSales'])->name('day-closing.post-owner-sales');
    Route::get('/day-closing/{dayClosing}/verify', [App\Http\Controllers\DayClosingController::class, 'showVerify'])->name('day-closing.verify.show');
    Route::post('/day-closing/{dayClosing}/verify', [App\Http\Controllers\DayClosingController::class, 'verify'])->name('day-closing.verify');

    // Business Settings (Owner)
    Route::get('/business-website', [App\Http\Controllers\BusinessWebsiteController::class, 'index'])->name('business-website.index');
    Route::put('/business-website/settings', [App\Http\Controllers\BusinessWebsiteController::class, 'updateSettings'])->name('business-website.settings.update');
    Route::put('/business-website/sections', [App\Http\Controllers\BusinessWebsiteController::class, 'updateSections'])->name('business-website.sections.update');
    Route::put('/business-website/payment-qr', [App\Http\Controllers\BusinessWebsiteController::class, 'updatePaymentQr'])->name('business-website.payment-qr.update');
    Route::get('/business-website/payment-qr/print', [App\Http\Controllers\BusinessWebsiteController::class, 'printPaymentQr'])->name('business-website.payment-qr.print');
    Route::get('/business-website/pages/{page}', [App\Http\Controllers\BusinessWebsiteController::class, 'editPage'])
        ->where('page', 'home|products|about|contact|order')
        ->name('business-website.edit-page');
    Route::put('/business-website/pages/{page}', [App\Http\Controllers\BusinessWebsiteController::class, 'updatePage'])
        ->where('page', 'home|products|about|contact|order')
        ->name('business-website.update-page');

    Route::get('/settings', [App\Http\Controllers\BusinessSettingsController::class, 'index'])->name('settings.index');
    Route::put('/settings/profile', [App\Http\Controllers\BusinessSettingsController::class, 'updateProfile'])->name('settings.profile.update');
    Route::match(['get', 'post', 'put'], '/settings/invoice-preview', [App\Http\Controllers\BusinessSettingsController::class, 'invoicePreview'])->name('settings.invoice-preview');
    Route::put('/settings/finance', [App\Http\Controllers\BusinessSettingsController::class, 'updateFinance'])->name('settings.finance.update');
    Route::put('/settings/stock', [App\Http\Controllers\BusinessSettingsController::class, 'updateStock'])->name('settings.stock.update');
    Route::put('/settings/appearance', [App\Http\Controllers\BusinessSettingsController::class, 'updateAppearance'])->name('settings.appearance.update');
    Route::put('/settings/automation', [App\Http\Controllers\BusinessSettingsController::class, 'updateAutomation'])->name('settings.automation.update');
    Route::put('/settings/shift-rules', [App\Http\Controllers\BusinessSettingsController::class, 'updateShiftRules'])->name('settings.shift-rules.update');
    Route::put('/settings/payment-methods', [App\Http\Controllers\BusinessSettingsController::class, 'updatePaymentMethods'])->name('settings.payment-methods.update');
    Route::put('/settings/payment-collection', [App\Http\Controllers\BusinessSettingsController::class, 'updatePaymentCollection'])->name('settings.payment-collection.update');

    // Sales Targets (Owner)
    Route::get('/sales-targets', [App\Http\Controllers\SalesTargetController::class, 'index'])->name('sales-targets.index');
    Route::post('/sales-targets', [App\Http\Controllers\SalesTargetController::class, 'store'])->name('sales-targets.store');
    Route::put('/sales-targets/{salesTarget}', [App\Http\Controllers\SalesTargetController::class, 'update'])->name('sales-targets.update');
    Route::delete('/sales-targets/{salesTarget}', [App\Http\Controllers\SalesTargetController::class, 'destroy'])->name('sales-targets.destroy');

    // Branches (Owner)
    Route::post('/businesses/switch', [App\Http\Controllers\BusinessSwitchController::class, 'switch'])->name('businesses.switch');
    Route::get('/branches', [App\Http\Controllers\BranchController::class, 'index'])->name('branches.index');
    Route::post('/branches/switch', [App\Http\Controllers\BranchController::class, 'switch'])->name('branches.switch');
    Route::post('/branches', [App\Http\Controllers\BranchController::class, 'store'])->name('branches.store');
    Route::put('/branches/{branch}', [App\Http\Controllers\BranchController::class, 'update'])->name('branches.update');
    Route::delete('/branches/{branch}', [App\Http\Controllers\BranchController::class, 'destroy'])->name('branches.destroy');

    // Owner Daily Business Report
    Route::get('/owner-reports', [App\Http\Controllers\OwnerDailyReportController::class, 'index'])->name('owner-reports.index');

    // Business Reports & Analytics
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [App\Http\Controllers\ReportController::class, 'index'])->name('index');
        Route::get('/daily-report', [App\Http\Controllers\ReportController::class, 'dailyReport'])->name('daily-report');
        Route::get('/payment-channels', [App\Http\Controllers\ReportController::class, 'paymentChannels'])->name('payment-channels');
        Route::get('/daily-items-sold', [App\Http\Controllers\ReportController::class, 'dailyItemsSold'])->name('daily-items-sold');
        Route::get('/circulation-profit', [App\Http\Controllers\ReportController::class, 'circulationProfit'])->name('circulation-profit');
        Route::get('/daily-sales', [App\Http\Controllers\ReportController::class, 'dailySales'])->name('daily-sales');
        Route::get('/expenses', [App\Http\Controllers\ReportController::class, 'expenses'])->name('expenses');
        Route::get('/profit', [App\Http\Controllers\ReportController::class, 'profit'])->name('profit');
        Route::get('/sales-analytics', [App\Http\Controllers\ReportController::class, 'salesAnalytics'])->name('sales-analytics');
        Route::get('/products', [App\Http\Controllers\ReportController::class, 'products'])->name('products');
        Route::get('/debts', [App\Http\Controllers\ReportController::class, 'debts'])->name('debts');
        Route::get('/cashiers', [App\Http\Controllers\ReportController::class, 'cashiers'])->name('cashiers');
        Route::get('/export/{reportKey}', [App\Http\Controllers\ReportController::class, 'export'])->name('export');
    });

    Route::get('/owner-reports/{date}', [App\Http\Controllers\OwnerDailyReportController::class, 'show'])->name('owner-reports.show')->where('date', '[0-9]{4}-[0-9]{2}-[0-9]{2}');
    Route::post('/owner-reports/{date}/expenses', [App\Http\Controllers\OwnerDailyReportController::class, 'storeExpense'])->name('owner-reports.expenses.store')->where('date', '[0-9]{4}-[0-9]{2}-[0-9]{2}');
    Route::delete('/owner-reports/{date}/expenses/{expense}', [App\Http\Controllers\OwnerDailyReportController::class, 'destroyExpense'])->name('owner-reports.expenses.destroy')->where('date', '[0-9]{4}-[0-9]{2}-[0-9]{2}');
    Route::post('/owner-reports/{date}/finalize', [App\Http\Controllers\OwnerDailyReportController::class, 'finalize'])->name('owner-reports.finalize')->where('date', '[0-9]{4}-[0-9]{2}-[0-9]{2}');

    // Expenses (Owner)
    Route::get('/petty-cash', [App\Http\Controllers\PettyCashController::class, 'index'])->name('petty-cash.index');
    Route::get('/petty-cash/balances', [App\Http\Controllers\PettyCashController::class, 'balances'])->name('petty-cash.balances');
    Route::post('/petty-cash', [App\Http\Controllers\PettyCashController::class, 'store'])->name('petty-cash.store');
    Route::delete('/petty-cash/{expense}', [App\Http\Controllers\PettyCashController::class, 'destroy'])->name('petty-cash.destroy');

    // Supplier Management
    Route::post('/suppliers/migrate-from-branch', [App\Http\Controllers\SupplierController::class, 'migrateFromBranch'])->name('suppliers.migrate-from-branch');
    Route::get('/suppliers/branch/{branch}/list', [App\Http\Controllers\SupplierController::class, 'listForBranch'])->name('suppliers.list-for-branch');
    Route::resource('/suppliers', App\Http\Controllers\SupplierController::class);

    // Customer Management
    Route::resource('/customers', App\Http\Controllers\CustomerController::class);
    Route::get('/customer-communications', [App\Http\Controllers\CustomerCommunicationController::class, 'index'])->name('customer-communications.index');
    Route::post('/customer-communications/send', [App\Http\Controllers\CustomerCommunicationController::class, 'send'])->name('customer-communications.send');
    Route::delete('/customer-communications/campaigns/{campaign}', [App\Http\Controllers\CustomerCommunicationController::class, 'cancelCampaign'])->name('customer-communications.cancel');

    // Staff Management Routes
    Route::post('/employees/{employee}/impersonate', [App\Http\Controllers\StaffImpersonationController::class, 'start'])->name('employees.impersonate');
    Route::post('/employees/{employee}/reset-password', [App\Http\Controllers\StaffController::class, 'resetPassword'])->name('employees.reset-password');
    Route::post('/employees/{employee}/toggle-status', [App\Http\Controllers\StaffController::class, 'toggleStatus'])->name('employees.toggle-status');
    Route::resource('/employees', App\Http\Controllers\StaffController::class);
    Route::resource('/roles', App\Http\Controllers\RoleController::class);
    });
});

Route::post('/stop-impersonating', [App\Http\Controllers\Admin\ImpersonationController::class, 'stopImpersonating'])->name('stop-impersonating')->middleware(['auth', 'check.user.active']);

Route::get('/subscription-expired', [App\Http\Controllers\SubscriptionController::class, 'expired'])
    ->name('subscription.expired')
    ->middleware('auth');
Route::get('/subscription-expired/invoices/{invoice}', [App\Http\Controllers\SubscriptionController::class, 'invoice'])
    ->name('subscription.invoice')
    ->middleware('auth');
