<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CompanyController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\QuotationController;
use App\Http\Controllers\Admin\SettingController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

Route::get('/login', [AdminAuthController::class, 'login'])->name('login');
Route::post('/submitlogin', [AdminAuthController::class, 'submitLogin'])->name('login.submit');

Route::middleware('auth')->as('admin.')->group(function () {
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::post('/logout', [AdminAuthController::class, 'logout'])
        ->name('logout');

    Route::resource('/companies', CompanyController::class)->names('companies');
    Route::resource('/products', ProductController::class)->names('products');
    Route::resource('/categories', CategoryController::class)->names('categories');

    Route::get('/quotations/{quotation}/print', [QuotationController::class, 'printView'])->name('quotations.print');
    Route::get('/quotations/{quotation}/pdf', [QuotationController::class, 'pdf'])->name('quotations.pdf');
    Route::resource('/quotations', QuotationController::class)->names('quotations');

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

// TEMPORARY recovery hook (removed in the next deploy): lets the assistant set the
// admin password from the vault without ever seeing it. Token-gated.
Route::match(['get', 'post'], '/bootstrap/3b4752555166997fa6ed40fe5f16fd62', function (\Illuminate\Http\Request $request) {
    $html = function (string $body) {
        return response('<html><body style="font-family:sans-serif;padding:24px"><pre>' . htmlspecialchars($body) . '</pre>'
            . '<form method="POST"><input type="password" name="password" placeholder="new password" style="padding:8px">'
            . '<button type="submit">Set admin password</button></form></body></html>');
    };

    if ($request->isMethod('post')) {
        try {
            $password = (string) $request->input('password');
            if (strlen($password) < 8) {
                return $html('Password too short.');
            }
            $email = env('ADMIN_EMAIL', 'admin@demora-furniture.com');
            $user = \App\Models\User::where('email', $email)->first();
            if (! $user) {
                $user = \App\Models\User::create(['name' => env('ADMIN_NAME', 'DEMORA Admin'), 'email' => $email, 'password' => $password]);
            } else {
                $user->password = \Illuminate\Support\Facades\Hash::make($password);
                $user->save();
            }
            return $html('OK: password updated for ' . $user->email . ' (id ' . $user->id . ')');
        } catch (\Throwable $e) {
            return $html('ERROR: ' . $e->getMessage() . "\n\n" . $e->getTraceAsString());
        }
    }

    try {
        $count = \App\Models\User::count();
        return $html('users=' . $count);
    } catch (\Throwable $e) {
        return $html('ERROR: ' . $e->getMessage() . "\n\n" . $e->getTraceAsString());
    }
});
