<?php

use App\Http\Controllers\SalePlatformController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ReturnReasonTypeController;
use App\Http\Controllers\MonthlyBudgetController;
use App\Http\Controllers\DailySaleController;
use App\Http\Controllers\DailyReturnController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\TwoFactorAuthController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DashboardAnalyticsController;
use App\Http\Controllers\FabricationController;
use App\Http\Controllers\PlatformController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SalesChartController;
use App\Http\Controllers\SellingChartExpenseController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\EcomActivityController;
use App\Http\Controllers\EcomTrackerDashboardController;
use App\Http\Controllers\EcomTrackerDashboardCompareController;
use App\Http\Controllers\EcommerceCtrSummaryController;
use App\Http\Controllers\EcommerceDepartmentProductSalesController;
use App\Http\Controllers\EcommerceRankingProductsController;
use App\Http\Controllers\Exports\UserExportController;
use App\Http\Controllers\SaleTrackingController;
use App\Http\Controllers\StyleStockReportController;
use App\Http\Controllers\Accounting\AccountController;
use App\Http\Controllers\Accounting\ExchangeRateController;
use App\Http\Controllers\Accounting\FinancialYearController;
use App\Http\Controllers\Accounting\GeneralLedgerController;
use App\Http\Controllers\Accounting\JournalController;
use App\Http\Controllers\Accounting\OfficeController;
use App\Http\Controllers\Accounting\VoucherController;
use Illuminate\Support\Facades\Auth;


Route::get('/', fn() => Auth::check()
    ? redirect()->route('admin.dashboard')
    : redirect()->route('admin.login'));

Route::prefix('admin')->name('admin.')->controller(AuthController::class)->group(function () {
    Route::get('/login', 'showLogin')->middleware('guest')->name('login');
    Route::post('/login', 'login')->middleware('throttle:10,1')->name('login.post');
    Route::post('/logout', 'logout')->middleware('auth')->name('logout');
});

Route::prefix('admin')->name('admin.')->middleware('guest')->controller(TwoFactorAuthController::class)->group(function () {
    Route::get('/two-factor/challenge', 'showChallenge')->name('two-factor.challenge');
    Route::post('/two-factor/challenge', 'verifyChallenge')->middleware('throttle:10,1')->name('two-factor.challenge.post');
    Route::get('/two-factor/setup', 'showSetup')->name('two-factor.setup');
    Route::post('/two-factor/setup', 'confirmSetup')->middleware('throttle:10,1')->name('two-factor.setup.post');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'two_factor.verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('users/{user}/reset-two-factor-devices', [UserController::class, 'resetTwoFactorDevices'])
        ->name('users.reset-two-factor-devices');
    Route::resource('users', UserController::class);
    Route::resource('roles', RoleController::class);
    Route::resource('platforms', PlatformController::class);
    Route::resource('activity-logs', ActivityLogController::class)->only(['index', 'show']);
    Route::get('ecom-activity', [EcomActivityController::class, 'index'])->name('ecom-activity.index');
    Route::get('ecom-activity/export', [EcomActivityController::class, 'export'])->name('ecom-activity.export');
    Route::get('ecom-activity/categories', [EcomActivityController::class, 'categories'])->name('ecom-activity.categories');
    Route::get('ecom-activity/{session}', [EcomActivityController::class, 'show'])->name('ecom-activity.show');
    Route::post('ecom-activity/{session}/proceed/{action}/payment-success', [EcomActivityController::class, 'storePaymentSuccessFromProceed'])
        ->name('ecom-activity.proceed-payment-success');
    Route::prefix('exports')->name('exports.')->controller(UserExportController::class)->group(function () {
        Route::get('active', 'active')->name('active');
        Route::get('{export}/status', 'status')->name('status');
        Route::get('{export}/download', 'download')->name('download');
        Route::post('{export}/dismiss', 'cancel')->name('dismiss');
    });
    Route::get('ecom-tracker/dashboard', [EcomTrackerDashboardController::class, 'index'])->name('ecom-tracker.dashboard');
    Route::get('ecom-tracker/dashboard/products', [EcomTrackerDashboardController::class, 'products'])->name('ecom-tracker.dashboard.products');
    Route::get('ecom-tracker/dashboard/products/export', [EcomTrackerDashboardController::class, 'exportProducts'])->name('ecom-tracker.dashboard.products.export');
    Route::post('ecom-tracker/dashboard/sync', [EcomTrackerDashboardController::class, 'sync'])->name('ecom-tracker.dashboard.sync');
    Route::get('ecom-tracker/dashboard/compare', [EcomTrackerDashboardCompareController::class, 'index'])->name('ecom-tracker.dashboard.compare');
    Route::get('ecommerce/ctr-summary', [EcommerceCtrSummaryController::class, 'index'])->name('ecommerce.ctr-summary.index');
    Route::get('ecommerce/ctr-summary/export', [EcommerceCtrSummaryController::class, 'export'])->name('ecommerce.ctr-summary.export');
    Route::get('ecommerce/department-product-sales', [EcommerceDepartmentProductSalesController::class, 'index'])->name('ecommerce.department-product-sales.index');
    Route::get('ecommerce/department-product-sales/export', [EcommerceDepartmentProductSalesController::class, 'export'])->name('ecommerce.department-product-sales.export');
    Route::get('ecommerce/ranking-products', [EcommerceRankingProductsController::class, 'index'])->name('ecommerce.ranking-products.index');
    Route::get('ecommerce/ranking-products/export', [EcommerceRankingProductsController::class, 'export'])->name('ecommerce.ranking-products.export');

    Route::controller(SalesChartController::class)->group(function () {
        Route::get('selling-chart/manage', 'index')->name('selling_chart.index');
        Route::get('selling-chart/get-color-by-search/{search}', 'getColorBySearch')->name('selling_chart.get.color');
        Route::get('selling-chart/get-size-range/{department_id}/{ch_info_id?}', 'getSizeRange')->name('selling_chart.get.size.range');
        Route::get('selling-chart/manage/create', 'create')->name('selling_chart.create');
        Route::get('selling-chart/get-dep-wise-cats/{department_id}', 'getDepWiseCats')->name('selling_chart.getDepWiseCats');
        Route::post('selling-chart/manage', 'store')->name('selling_chart.store');
        Route::get('selling-chart/manage/upload-sheet', 'uploadSheet')->name('selling_chart.upload.sheet');
        Route::post('selling-chart/manage/import', 'import')->name('selling_chart.import');
        Route::get('selling-chart/manage/{id}/edit', 'edit')->name('selling_chart.edit');
        Route::put('selling-chart/manage/{id}', 'update')->name('selling_chart.update');
        Route::delete('selling-chart/manage/{id}', 'destroy')->name('selling_chart.destroy');
        Route::get('selling-chart/manage/bulk-edit', 'bulkEdit')->name('selling_chart.bulk.edit');
        Route::post('selling-chart/manage/bulk-update', 'bulkUpdate')->name('selling_chart.bulk.update');
        Route::post('selling-chart/manage/approve/{id}', 'approve')->name('selling_chart.approve');
        Route::get('selling-chart/manage/view/{id}', 'viewSingleChart')->name('selling_chart.view.single.chart');
        Route::get('selling-chart/forecasting', 'forecasting')->name('selling_chart.forecasting');
        Route::get('selling-chart/discounts', 'discounts')->name('selling_chart.discounts');
        Route::get('selling-chart/save-existing-discounts', 'saveExistingDiscounts')->name('selling_chart.save.existing.discounts');
        Route::post('selling-chart/calculate-platform-profit', 'calculateProfit')
            ->name('selling_chart.calculate.platform.profit');
        Route::post('selling-chart/save-platform-discount-price', 'savePlatformDiscountPrice')
            ->name('selling_chart.save.platform.discount.price');
    });
    Route::controller(FabricationController::class)->group(function () {
        Route::get('selling-chart/fabrication', 'index')->name('selling_chart.fabrication.index');
        Route::get('selling-chart/fabrication/create', 'create')->name('selling_chart.fabrication.create');
        Route::post('selling-chart/fabrication', 'store')->name('selling_chart.fabrication.store');
    });
    Route::controller(SellingChartExpenseController::class)->group(function () {
        Route::get('selling-chart/expense', 'index')->name('selling_chart.expense.index');
        Route::get('selling-chart/expense/create', 'create')->name('selling_chart.expense.create');
        Route::post('selling-chart/expense', 'store')->name('selling_chart.expense.store');
        Route::get('selling-chart/expense/{id}/edit', 'edit')->name('selling_chart.expense.edit');
        Route::put('selling-chart/expense/{id}', 'update')->name('selling_chart.expense.update');
        Route::delete('selling-chart/expense/{id}', 'destroy')->name('selling_chart.expense.destroy');
    });
    Route::controller(ProfileController::class)->group(function () {
        /*~~~~~~~~~~~~~~ PROFILE AND PASSWORD MANAGE ~~~~~~~~~~~~~~*/
        Route::get('profile', 'index')->name('profile');
        // Route::get('profile/edit', 'edit')->name('profile.edit');
        // Route::post('profile/update', 'update')->name('profile.update');
        Route::get('change-password', 'changePassword')->name('change.password');
        Route::post('password/update', 'passwordUpdate')->name('password.update.post');
    });


    Route::controller(StyleStockReportController::class)->group(function () {
        Route::get('style/stock', 'index')->name('style.stock.index');
        Route::get('style/stock/{style}/discounts', 'viewDiscount')->name('style.stock.discounts');
        Route::get('style/stock/{style}/detail', 'viewStyleDetail')->name('style.stock.detail');
    });


    Route::prefix('sales-spends')->group(function () {
        Route::get('dashboard', [DashboardAnalyticsController::class, 'index'])->name('sales.analytics');
        Route::get('analytics/export', [DashboardAnalyticsController::class, 'export'])->name('sales.analytics.export');
        Route::get('sales-report', [DashboardAnalyticsController::class, 'reportExport'])->name('sales.analytics.report');
        Route::resource('return-reason', ReturnReasonTypeController::class);
        Route::resource('sale-platforms', SalePlatformController::class);
        Route::resource('monthly-budgets', MonthlyBudgetController::class);
        Route::resource('daily-sales', DailySaleController::class);
        Route::resource('daily-returns', DailyReturnController::class);

        Route::prefix('ads-performance')->name('ads-performance.')->controller(SaleTrackingController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/report', 'report')->name('report');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{saleTracking}/edit', 'edit')->name('edit');
            Route::put('/{saleTracking}', 'update')->name('update');
            Route::delete('/{saleTracking}', 'destroy')->name('destroy');
            Route::get('/export', 'export')->name('export');
        });

        // Export routes
        Route::get('return-reason-types-export', [ReturnReasonTypeController::class, 'export'])->name('return-reason.export');
        Route::get('sale-platforms-export', [SalePlatformController::class, 'export'])->name('sale-platforms.export');
        Route::get('monthly-budgets-export', [MonthlyBudgetController::class, 'export'])->name('monthly-budgets.export');
        Route::get('daily-sales-export', [DailySaleController::class, 'export'])->name('daily-sales.export');
        Route::get('daily-returns-export', [DailyReturnController::class, 'export'])->name('daily-returns.export');
        // Returns platform IDs already saved for a given date (used by JS to block duplicates)
        Route::get('daily-sales-used-platforms', [DailySaleController::class, 'usedPlatformsForDate'])->name('daily-sales.usedPlatforms');
    });

    Route::prefix('accounting')->name('accounting.')->group(function () {
        Route::resource('offices', OfficeController::class)->except(['destroy']);
        Route::resource('accounts', AccountController::class)->except(['destroy']);
        Route::resource('financial-years', FinancialYearController::class)->only(['index', 'create', 'store', 'show']);
        Route::post('financial-years/{financial_year}/close', [FinancialYearController::class, 'closeYear'])->name('financial-years.close');
        Route::post('financial-years/{financial_year}/reopen', [FinancialYearController::class, 'reopenYear'])->name('financial-years.reopen');
        Route::post('financial-years/{financial_year}/lock', [FinancialYearController::class, 'lockYear'])->name('financial-years.lock');
        Route::post('fiscal-periods/{fiscal_period}/close', [FinancialYearController::class, 'closePeriod'])->name('fiscal-periods.close');
        Route::post('fiscal-periods/{fiscal_period}/reopen', [FinancialYearController::class, 'reopenPeriod'])->name('fiscal-periods.reopen');
        Route::post('fiscal-periods/{fiscal_period}/lock', [FinancialYearController::class, 'lockPeriod'])->name('fiscal-periods.lock');
        Route::resource('exchange-rates', ExchangeRateController::class)->only(['index', 'create', 'store', 'edit', 'update']);
        Route::post('exchange-rates/{exchange_rate}/approve', [ExchangeRateController::class, 'approve'])->name('exchange-rates.approve');
        Route::prefix('vouchers')->name('vouchers.')->group(function () {
            Route::get('/', [VoucherController::class, 'index'])->name('index');
            Route::get('create', [VoucherController::class, 'create'])->name('create');
            Route::post('create/form', [VoucherController::class, 'storeCreateForm'])->name('create.form.store');
            Route::get('create/form/{voucher}', [VoucherController::class, 'createForm'])->name('create.form');
            Route::post('create/form/{voucher}/header-lines', [VoucherController::class, 'saveCreateFormHeaderLines'])->name('create.form.header-lines');
            Route::post('create/form/{voucher}/attachments', [VoucherController::class, 'saveCreateFormAttachments'])->name('create.form.attachments');
            Route::get('create/form/{voucher}/review', [VoucherController::class, 'createFormReview'])->name('create.form.review');
            Route::get('{voucher}/attachments/download-all', [VoucherController::class, 'downloadAllAttachments'])->name('attachments.download-all');
            Route::get('{voucher}/attachments/{attachment}/download', [VoucherController::class, 'downloadAttachment'])->name('attachments.download');
            Route::post('{voucher}/status', [VoucherController::class, 'updateStatus'])->name('status');
            Route::delete('{voucher}', [VoucherController::class, 'destroy'])->name('destroy');
            Route::get('types', [VoucherController::class, 'types'])->name('types');
            Route::post('types/{voucher_type}/toggle-active', [VoucherController::class, 'toggleTypeActive'])->name('types.toggle-active');
        });
        Route::get('journals', [JournalController::class, 'index'])->name('journals.index');
        Route::get('journals/{journal}', [JournalController::class, 'show'])->name('journals.show');
        Route::get('general-ledger', [GeneralLedgerController::class, 'index'])->name('journals.ledger');
    });
});
