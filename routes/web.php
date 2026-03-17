<?php

use App\Http\Controllers\CompanyController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\CompanyController as AdminCompanyController;
use App\Http\Controllers\Admin\PageController as AdminPageController;
use App\Http\Controllers\Admin\CompanyImportController;
use Illuminate\Support\Facades\Route;

// ── Public routes ────────────────────────────────────────────────────────────

Route::get('/', function () {
    return redirect()->route('companies.index');
})->name('home');

Route::get('/foretag', [CompanyController::class, 'index'])->name('companies.index');
Route::get('/foretag/{slug}', [CompanyController::class, 'show'])->name('companies.show');

Route::get('/sida/{slug}', [PageController::class, 'show'])->name('pages.show');

// ── Admin auth routes (no middleware) ────────────────────────────────────────

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login',  [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});

// ── Admin routes (protected) ─────────────────────────────────────────────────

Route::prefix('admin')
    ->name('admin.')
    ->middleware('admin')
    ->group(function () {

        // Dashboard
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

        // Companies – resource + extras
        Route::resource('companies', AdminCompanyController::class)
            ->parameters(['companies' => 'company'])
            ->names('companies');

        Route::patch('/companies/{company}/toggle',          [AdminCompanyController::class, 'toggle'])->name('companies.toggle');
        Route::post('/companies/{id}/restore',               [AdminCompanyController::class, 'restore'])->name('companies.restore');
        Route::delete('/companies/{company}/images/{image}', [AdminCompanyController::class, 'destroyImage'])->name('companies.images.destroy');

        // Pages – resource
        Route::resource('pages', AdminPageController::class)
            ->parameters(['pages' => 'page'])
            ->names('pages');

        // Company Imports (file upload + queue)
        Route::get('/imports',                      [CompanyImportController::class, 'index'])->name('imports.index');
        Route::get('/imports/create',               [CompanyImportController::class, 'create'])->name('imports.create');
        Route::post('/imports',                     [CompanyImportController::class, 'store'])->name('imports.store');
        Route::get('/imports/{import}',             [CompanyImportController::class, 'show'])->name('imports.show');
        Route::get('/imports/{import}/status',       [CompanyImportController::class, 'statusJson'])->name('imports.status');
        Route::post('/imports/{import}/retry',       [CompanyImportController::class, 'retry'])->name('imports.retry');
    });
