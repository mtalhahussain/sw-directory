<?php

use App\Http\Controllers\CompanyController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\CompanyController as AdminCompanyController;
use App\Http\Controllers\Admin\PageController as AdminPageController;
use App\Http\Controllers\Admin\CompanyImportController;
use App\Http\Controllers\Admin\CompanyFinancialController;
use App\Http\Controllers\Admin\CompanyFaqController;
use App\Http\Controllers\Admin\CompanyCertificationController;
use App\Http\Controllers\Admin\CompanyServiceController;
use App\Http\Controllers\Admin\CompanyOpeningHourController;
use App\Http\Controllers\Admin\CompanySocialController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\SiteSettingController;
use App\Http\Controllers\Admin\LeadController as AdminLeadController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\GoogleAvatarProxyController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;

// ── Language switch ──────────────────────────────────────────────────────────

Route::get('/language/{locale}', function (string $locale) {
    if (in_array($locale, ['sv', 'en'], true)) {
        Session::put('locale', $locale);
    }
    return redirect(url()->previous(route('companies.index')));
})->name('language.switch');

// ── Public routes ────────────────────────────────────────────────────────────

Route::get('/', function () {
    return redirect()->route('companies.index');
})->name('home');

Route::get('/sitemap.xml', [SitemapController::class, 'index'])->name('sitemap');

// Proxies Google review author avatars (avoids browser-side 429 throttling on lh3.googleusercontent.com hotlinks).
Route::get('/google-avatar', [GoogleAvatarProxyController::class, 'show'])->name('google.avatar');

Route::get('/foretag', [CompanyController::class, 'index'])->name('companies.index');
Route::get('/foretag-suggest', [CompanyController::class, 'suggest'])->name('companies.suggest');
Route::get('/foretag/{slug}', [CompanyController::class, 'show'])->name('companies.show');

Route::post('/foretag/{slug}/leads', [LeadController::class, 'store'])
    ->name('companies.leads.store')
    ->middleware('throttle:5,1');

Route::get('/sida/{slug}', [PageController::class, 'show'])->name('pages.show');

Route::get('/favoriter', function () {
    return view('favorites.index');
})->name('favorites.index');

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

        // Profile
        Route::get('/profile',                    [ProfileController::class, 'show'])->name('profile');
        Route::put('/profile/info',               [ProfileController::class, 'updateInfo'])->name('profile.info');
        Route::put('/profile/password',           [ProfileController::class, 'updatePassword'])->name('profile.password');

        // Companies – resource + extras
        Route::resource('companies', AdminCompanyController::class)
            ->parameters(['companies' => 'company'])
            ->names('companies')
            ->withTrashed();

        Route::patch('/companies/{company}/toggle',          [AdminCompanyController::class, 'toggle'])->name('companies.toggle');
        Route::post('/companies/{id}/restore',               [AdminCompanyController::class, 'restore'])->name('companies.restore');
        Route::delete('/companies/{id}/force-delete',         [AdminCompanyController::class, 'forceDelete'])->name('companies.force-delete');
        Route::delete('/companies/{company}/images/{image}', [AdminCompanyController::class, 'destroyImage'])->name('companies.images.destroy');

        // Company Financials (nested under companies)
        Route::get('/companies/{company}/financials/create',                 [CompanyFinancialController::class, 'create'])->name('companies.financials.create');
        Route::post('/companies/{company}/financials',                       [CompanyFinancialController::class, 'store'])->name('companies.financials.store');
        Route::get('/companies/{company}/financials/{financial}/edit',       [CompanyFinancialController::class, 'edit'])->name('companies.financials.edit');
        Route::put('/companies/{company}/financials/{financial}',            [CompanyFinancialController::class, 'update'])->name('companies.financials.update');
        Route::delete('/companies/{company}/financials/{financial}',         [CompanyFinancialController::class, 'destroy'])->name('companies.financials.destroy');

        // Company FAQs (nested under companies)
        Route::get('/companies/{company}/faqs/create',        [CompanyFaqController::class, 'create'])->name('companies.faqs.create');
        Route::post('/companies/{company}/faqs',               [CompanyFaqController::class, 'store'])->name('companies.faqs.store');
        Route::get('/companies/{company}/faqs/{faq}/edit',     [CompanyFaqController::class, 'edit'])->name('companies.faqs.edit');
        Route::put('/companies/{company}/faqs/{faq}',          [CompanyFaqController::class, 'update'])->name('companies.faqs.update');
        Route::delete('/companies/{company}/faqs/{faq}',       [CompanyFaqController::class, 'destroy'])->name('companies.faqs.destroy');

        // Company Certifications (nested under companies)
        Route::get('/companies/{company}/certifications/create',            [CompanyCertificationController::class, 'create'])->name('companies.certifications.create');
        Route::post('/companies/{company}/certifications',                   [CompanyCertificationController::class, 'store'])->name('companies.certifications.store');
        Route::get('/companies/{company}/certifications/{certification}/edit', [CompanyCertificationController::class, 'edit'])->name('companies.certifications.edit');
        Route::put('/companies/{company}/certifications/{certification}',    [CompanyCertificationController::class, 'update'])->name('companies.certifications.update');
        Route::delete('/companies/{company}/certifications/{certification}', [CompanyCertificationController::class, 'destroy'])->name('companies.certifications.destroy');

        // Company Services (nested under companies)
        Route::get('/companies/{company}/services/create',         [CompanyServiceController::class, 'create'])->name('companies.services.create');
        Route::post('/companies/{company}/services',                 [CompanyServiceController::class, 'store'])->name('companies.services.store');
        Route::get('/companies/{company}/services/{service}/edit',  [CompanyServiceController::class, 'edit'])->name('companies.services.edit');
        Route::put('/companies/{company}/services/{service}',       [CompanyServiceController::class, 'update'])->name('companies.services.update');
        Route::delete('/companies/{company}/services/{service}',    [CompanyServiceController::class, 'destroy'])->name('companies.services.destroy');

        // Company Opening Hours (nested under companies, single edit/update)
        Route::get('/companies/{company}/opening-hours', [CompanyOpeningHourController::class, 'edit'])->name('companies.opening-hours.edit');
        Route::put('/companies/{company}/opening-hours',  [CompanyOpeningHourController::class, 'update'])->name('companies.opening-hours.update');

        // Company Socials (nested under companies, single edit/update)
        Route::get('/companies/{company}/socials', [CompanySocialController::class, 'edit'])->name('companies.socials.edit');
        Route::put('/companies/{company}/socials',  [CompanySocialController::class, 'update'])->name('companies.socials.update');

        // Pages – resource
        Route::resource('pages', AdminPageController::class)
            ->parameters(['pages' => 'page'])
            ->names('pages');

        // Site settings (homepage hero image, etc.)
        Route::get('/settings',              [SiteSettingController::class, 'edit'])->name('settings.edit');
        Route::put('/settings',               [SiteSettingController::class, 'update'])->name('settings.update');
        Route::delete('/settings/hero-image', [SiteSettingController::class, 'destroyHeroImage'])->name('settings.hero-image.destroy');

        // Leads (top-level, spans all companies)
        Route::get('/leads',           [AdminLeadController::class, 'index'])->name('leads.index');
        Route::delete('/leads/{lead}', [AdminLeadController::class, 'destroy'])->name('leads.destroy');

        // Company Imports (file upload + queue)
        Route::get('/imports',                      [CompanyImportController::class, 'index'])->name('imports.index');
        Route::get('/imports/create',               [CompanyImportController::class, 'create'])->name('imports.create');
        Route::post('/imports',                     [CompanyImportController::class, 'store'])->name('imports.store');
        Route::get('/imports/{import}',             [CompanyImportController::class, 'show'])->name('imports.show');
        Route::get('/imports/{import}/status',       [CompanyImportController::class, 'statusJson'])->name('imports.status');
        Route::post('/imports/{import}/retry',       [CompanyImportController::class, 'retry'])->name('imports.retry');
        Route::post('/imports/{import}/process-now', [CompanyImportController::class, 'processNow'])->name('imports.process-now');
    });
