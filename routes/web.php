<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CompanyController;
use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\DemoDataController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\QuotationController;
use App\Http\Controllers\Admin\SettingController;
use Illuminate\Support\Facades\Route;

// Opening the site lands on a new quotation; only a signed-out visitor sees the login.
Route::get('/', fn () => auth()->check()
    ? redirect()->route('admin.quotations.create')
    : redirect()->route('login'));

Route::get('/locale/{locale}', function (string $locale) {
    abort_unless(in_array($locale, ['ar', 'en'], true), 404);
    session(['locale' => $locale]);
    app()->setLocale($locale);

    return redirect()->back();
})->name('locale.switch');

Route::get('/login', [AdminAuthController::class, 'login'])->name('login');
Route::post('/submitlogin', [AdminAuthController::class, 'submitLogin'])->name('login.submit');

// Public quotation page: the long token is the only key, no sign-in.
Route::middleware('throttle:60,1')->group(function () {
    Route::get('/q/{token}', [\App\Http\Controllers\PublicQuotationController::class, 'show'])->name('quotations.public.show');
    Route::get('/q/{token}/pdf', [\App\Http\Controllers\PublicQuotationController::class, 'pdf'])->name('quotations.public.pdf');
    Route::get('/q/{token}/word', [\App\Http\Controllers\PublicQuotationController::class, 'word'])->name('quotations.public.word');
    Route::get('/q/{token}/powerpoint', [\App\Http\Controllers\PublicQuotationController::class, 'powerpoint'])->name('quotations.public.powerpoint');
});

Route::middleware('auth')->as('admin.')->group(function () {
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');

    // Demo catalogue: fill the showroom, or wipe it in one go.
    Route::post('/demo-data', [DemoDataController::class, 'seed'])->name('demo-data.seed');
    Route::delete('/demo-data', [DemoDataController::class, 'clear'])->name('demo-data.clear');

    Route::post('/logout', [AdminAuthController::class, 'logout'])
        ->name('logout');

    // Quick add from the reusable customer modal, before the resource routes.
    Route::post('/companies/quick', [CompanyController::class, 'quickStore'])->name('companies.quick-store');

    Route::resource('/companies', CompanyController::class)->names('companies');
    Route::resource('/products', ProductController::class)->names('products');
    Route::resource('/categories', CategoryController::class)->names('categories');

    Route::get('/quotations/{quotation}/print', [QuotationController::class, 'printView'])->name('quotations.print');
    Route::get('/quotations/{quotation}/pdf', [QuotationController::class, 'pdf'])->name('quotations.pdf');
    Route::get('/quotations/{quotation}/word', [QuotationController::class, 'word'])->name('quotations.word');
    Route::get('/quotations/{quotation}/powerpoint', [QuotationController::class, 'powerpoint'])->name('quotations.powerpoint');
    Route::resource('/quotations', QuotationController::class)->names('quotations');

    // Backup: one click, the database plus the uploaded files in a single ZIP.
    Route::get('/settings/backup', [BackupController::class, 'index'])->name('settings.backup.edit');
    Route::get('/settings/backup/download', [BackupController::class, 'download'])
        ->middleware('throttle:10,1')
        ->name('settings.backup.download');

    Route::get('/settings/profile', [ProfileController::class, 'edit'])->name('settings.profile.edit');
    Route::put('/settings/profile', [ProfileController::class, 'updateProfile'])->name('settings.profile.update');
    Route::put('/settings/password', [ProfileController::class, 'updatePassword'])->name('settings.password.update');
    Route::put('/settings/branding', [ProfileController::class, 'updateBranding'])->name('settings.branding.update');

    Route::get('/settings/site', [SettingController::class, 'site'])->name('settings.site.edit');
    Route::put('/settings/site', [SettingController::class, 'updateSite'])->name('settings.site.update');

    // Kept so old links keep working; both now open the single site settings page.
    Route::get('/settings/terms', [SettingController::class, 'edit'])->name('settings.terms.edit');
    Route::put('/settings/terms', [SettingController::class, 'update'])->name('settings.terms.update');
});
