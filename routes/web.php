<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\ProductTargetController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\GeneralTargetController;
use App\Http\Controllers\GeneralTargetSalesImportController;
use App\Http\Controllers\ProvinceController;
use App\Http\Controllers\VisitorController;
use App\Http\Controllers\VisitorPortalController;
use App\Http\Controllers\DistributionCompanyController;
use App\Http\Controllers\SmsSettingsController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuthController::class, 'visitorLogin'])->name('visitor.login');
Route::get('/login', fn () => redirect()->route('visitor.login'))->name('login');
Route::post('/login', [AuthController::class, 'storeVisitor'])->middleware('throttle:5,1')->name('login.store');
Route::middleware('auth')->prefix('visitor')->name('visitor.')->group(function () {
    Route::get('/home', [VisitorPortalController::class, 'home'])->name('home');
    Route::get('/profile', [VisitorPortalController::class, 'profile'])->name('profile');
    Route::get('/reports', [VisitorPortalController::class, 'reports'])->name('reports');
    Route::get('/notifications', [VisitorPortalController::class, 'notifications'])->name('notifications');
    Route::get('/targets/{target}', [VisitorPortalController::class, 'target'])->name('targets.show');
});
Route::post('/logout', [AuthController::class, 'destroy'])->middleware('auth')->name('logout');

Route::prefix('admin')->group(function () {
    Route::get('/login', [AuthController::class, 'adminLogin'])->name('admin.login');
    Route::post('/login', [AuthController::class, 'storeAdmin'])->middleware('throttle:5,1')->name('admin.login.store');
    Route::middleware(['auth', 'admin.access'])->group(function () {
        Route::get('/settings/sms', [SmsSettingsController::class, 'index'])->name('sms-settings.index');
        Route::put('/settings/sms', [SmsSettingsController::class, 'update'])->name('sms-settings.update');
        Route::post('/settings/sms/test', [SmsSettingsController::class, 'test'])->middleware('throttle:2,1')->name('sms-settings.test');
        Route::get('/', fn () => redirect()->route('admin.dashboard'))->name('home');
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('admin.dashboard');
        Route::get('/product-targets', [ProductTargetController::class, 'index'])->name('product-targets.index');
        Route::get('/general-targets', [GeneralTargetController::class, 'index'])->name('general-targets.index');
        Route::post('/general-target-sales/import', [GeneralTargetSalesImportController::class, 'store'])->name('general-target-sales.import');
        Route::post('/general-target-sales/imports/{import}/void', [GeneralTargetSalesImportController::class, 'void'])->name('general-target-sales.imports.void');
        Route::post('/general-targets', [GeneralTargetController::class, 'store'])->name('general-targets.store');
        Route::get('/general-targets/{target}/template', [GeneralTargetController::class, 'downloadTemplate'])->name('general-targets.template');
        Route::post('/general-targets/{target}/final-file', [GeneralTargetController::class, 'uploadFinalFile'])->name('general-targets.final-file');
        Route::post('/general-targets/{target}/toggle-status', [GeneralTargetController::class, 'toggleStatus'])->name('general-targets.toggle-status');
        Route::delete('/general-targets/{target}', [GeneralTargetController::class, 'destroy'])->name('general-targets.destroy');
        Route::post('/general-targets/{target}/restore', [GeneralTargetController::class, 'restore'])->name('general-targets.restore');
        Route::delete('/general-targets/{target}/force', [GeneralTargetController::class, 'forceDestroy'])->name('general-targets.force-destroy');
        Route::get('/products', [ProductController::class, 'index'])->name('products.index');
        Route::post('/products', [ProductController::class, 'store'])->name('products.store');
        Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::post('/products/{product}/toggle-status', [ProductController::class, 'toggleStatus'])->name('products.toggle-status');
        Route::get('/product-targets/{target}/allocation-template', [ProductTargetController::class, 'downloadAllocationTemplate'])->name('product-targets.allocation-template');
        Route::post('/product-targets/{target}/allocation-file', [ProductTargetController::class, 'uploadAllocationFile'])->name('product-targets.allocation-file');
        Route::get('/product-targets/import-sample', [ProductTargetController::class, 'downloadImportSample'])->name('product-targets.import-sample');
        Route::get('/distribution-companies', [DistributionCompanyController::class, 'index'])->name('distribution-companies.index');
        Route::post('/distribution-companies', [DistributionCompanyController::class, 'store'])->name('distribution-companies.store');
        Route::put('/distribution-companies/{distributionCompany}', [DistributionCompanyController::class, 'update'])->name('distribution-companies.update');
        Route::post('/distribution-companies/{distributionCompany}/toggle-status', [DistributionCompanyController::class, 'toggleStatus'])->name('distribution-companies.toggle-status');
        Route::get('/visitors', [VisitorController::class, 'index'])->name('visitors.index');
        Route::get('/visitors/import-sample', [VisitorController::class, 'downloadImportSample'])->name('visitors.import-sample');
        Route::get('/visitors/export', [VisitorController::class, 'export'])->name('visitors.export');
        Route::post('/visitors/import', [VisitorController::class, 'import'])->middleware('throttle:5,1')->name('visitors.import');
        Route::post('/visitors', [VisitorController::class, 'store'])->name('visitors.store');
        Route::put('/visitors/{visitor}', [VisitorController::class, 'update'])->name('visitors.update');
        Route::post('/visitors/{visitor}/toggle-status', [VisitorController::class, 'toggleStatus'])->name('visitors.toggle-status');
        Route::get('/provinces', [ProvinceController::class, 'index'])->name('provinces.index');
        Route::post('/provinces', [ProvinceController::class, 'store'])->name('provinces.store');
        Route::put('/provinces/{province}', [ProvinceController::class, 'update'])->name('provinces.update');
        Route::post('/provinces/{province}/toggle-status', [ProvinceController::class, 'toggleStatus'])->name('provinces.toggle-status');
        Route::get('/brands', [BrandController::class, 'index'])->name('brands.index');
        Route::post('/brands', [BrandController::class, 'store'])->name('brands.store');
        Route::put('/brands/{brand}', [BrandController::class, 'update'])->name('brands.update');
        Route::post('/brands/{brand}/toggle-status', [BrandController::class, 'toggleStatus'])->name('brands.toggle-status');
        Route::post('/product-targets', [ProductTargetController::class, 'store'])->name('product-targets.store');
        Route::post('/product-targets/{target}/imports', [ProductTargetController::class, 'import'])->name('product-targets.import');
        Route::post('/product-target-imports/{import}/void', [ProductTargetController::class, 'voidImport'])->name('product-target-imports.void');
    });
});
