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
use App\Http\Controllers\Accounting\ExpenseCategoryController;
use App\Http\Controllers\Accounting\AssetController;
use App\Http\Controllers\Accounting\ExpenseController;
use App\Http\Controllers\Accounting\FxRateController;
use App\Http\Controllers\Accounting\AccountingDashboardController;
use App\Http\Controllers\Accounting\OfficeController;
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
    Route::prefix('accounting')->name('accounting.')->group(function () {
        Route::get('offices/export', [OfficeController::class, 'export'])->name('offices.export');
        Route::get('dashboard', [AccountingDashboardController::class, 'index'])
            ->name('dashboard');
        Route::resource('offices', OfficeController::class)
            ->parameters(['offices' => 'office']);
        Route::get('expense-categories/export', [ExpenseCategoryController::class, 'export'])->name('expense-categories.export');
        Route::resource('expense-categories', ExpenseCategoryController::class)
            ->parameters(['expense-categories' => 'expenseCategory']);
        Route::get('fx-rates/export', [FxRateController::class, 'export'])->name('fx-rates.export');
        Route::get('fx-rates/year/edit', [FxRateController::class, 'editYear'])->name('fx-rates.year.edit');
        Route::post('fx-rates/year', [FxRateController::class, 'saveYear'])->name('fx-rates.year.store');
        Route::resource('fx-rates', FxRateController::class)
            ->parameters(['fx-rates' => 'fxRate']);
        Route::get('expenses/{expense}/attachments/{attachment}/download', [ExpenseController::class, 'downloadAttachment'])
            ->name('expenses.attachments.download');
        Route::delete('expenses/{expense}/attachments/{attachment}', [ExpenseController::class, 'destroyAttachment'])
            ->name('expenses.attachments.destroy');
        Route::post('expenses/{expense}/capitalize', [ExpenseController::class, 'capitalize'])
            ->name('expenses.capitalize');
        Route::resource('expenses', ExpenseController::class)
            ->parameters(['expenses' => 'expense']);
        Route::get('assets/post-depreciation', [AssetController::class, 'postDepreciationForm'])
            ->name('assets.post-depreciation.form');
        Route::post('assets/post-depreciation', [AssetController::class, 'postDepreciation'])
            ->name('assets.post-depreciation.store');
        Route::resource('assets', AssetController::class)
            ->only(['index', 'show'])
            ->parameters(['assets' => 'asset']);
    });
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
});
