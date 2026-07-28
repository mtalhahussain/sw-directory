# Homepage + Free Profile + Mobile Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Redesign the homepage landing content, enrich the free/basic company profile with upsell banners, a map, a share block, and a similar-companies section, wire up a real sitewide navbar, and apply mobile-responsive polish — per `docs/superpowers/specs/2026-07-28-homepage-free-profile-mobile-design.md`. The Premium template (sub-project 3) and admin panel are untouched.

**Architecture:** No new route or dedicated homepage view — the homepage stays inside `companies.index`'s existing "no search" branch. Two new CMS pages (`for-foretag`, `om-oss`) are seeded via the existing `Page` model so every "become Premium" CTA has a real destination. The map block already built for the Premium template is extracted into a shared partial reused by the free profile. A new `trade` query param on `/foretag` does a plain `industry_classification LIKE` filter (mirrors the existing "plain browse by county" bypass already in `CompanyController::index`) so the homepage's popular-search pills and nearby-city tiles work without guessing real SNI codes.

**Tech Stack:** Laravel 12, Bootstrap 5 (existing convention, no new CSS framework), PHPUnit + SQLite (tests), bilingual `lang/en/*` + `lang/sv/*`.

---

### Task 1: CMS pages — `PageFactory`, `PageSeeder`, wired into `DatabaseSeeder`

**Files:**
- Create: `database/factories/PageFactory.php`
- Create: `database/seeders/PageSeeder.php`
- Modify: `database/seeders/DatabaseSeeder.php`
- Test: `tests/Feature/PageSeederTest.php`

No CMS destination exists yet for "become Premium" CTAs (confirmed: no route, no seeded page, no hardcoded slug anywhere in the codebase). This task creates two pages — `for-foretag` (the Premium pitch, also used by the new navbar dropdown) and `om-oss` — through the existing `Page` model, so every later task can link to them.

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/PageSeederTest.php`:
```php
<?php

namespace Tests\Feature;

use App\Models\Page;
use Database\Seeders\PageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_for_foretag_and_om_oss_pages(): void
    {
        $this->seed(PageSeeder::class);

        $this->assertDatabaseHas('pages', ['slug' => 'for-foretag', 'is_published' => true]);
        $this->assertDatabaseHas('pages', ['slug' => 'om-oss', 'is_published' => true]);
    }

    public function test_seeded_pages_render_via_the_pages_show_route(): void
    {
        $this->seed(PageSeeder::class);

        $response = $this->get(route('pages.show', 'for-foretag'));

        $response->assertOk();
        $response->assertSee('För företag');
    }

    public function test_running_the_seeder_twice_does_not_duplicate_rows(): void
    {
        $this->seed(PageSeeder::class);
        $this->seed(PageSeeder::class);

        $this->assertEquals(1, Page::where('slug', 'for-foretag')->count());
        $this->assertEquals(1, Page::where('slug', 'om-oss')->count());
    }
}
```

- [ ] **Step 2: Run it to verify it fails**

Run: `php artisan test --filter=PageSeederTest`
Expected: FAIL — `Database\Seeders\PageSeeder` doesn't exist yet.

- [ ] **Step 3: Create the factory**

Create `database/factories/PageFactory.php` (no factory exists for `Page` yet — needed here and by later tests):
```php
<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Page>
 */
class PageFactory extends Factory
{
    public function definition(): array
    {
        $title = fake()->sentence(3);

        return [
            'title'         => rtrim($title, '.'),
            'slug'          => Str::slug($title) . '-' . fake()->unique()->numerify('####'),
            'content'       => '<p>' . fake()->paragraph() . '</p>',
            'excerpt'       => fake()->sentence(),
            'location'      => 'footer',
            'sort_order'    => 0,
            'is_published'  => true,
            'published_at'  => now(),
        ];
    }
}
```

- [ ] **Step 4: Create the seeder**

Create `database/seeders/PageSeeder.php`:
```php
<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;

class PageSeeder extends Seeder
{
    public function run(): void
    {
        Page::firstOrCreate(
            ['slug' => 'for-foretag'],
            [
                'title'        => 'För företag',
                'content'      => '<p>Vill du synas mer och få fler kunder? Med en Premium-profil på '
                    . 'Företagskatalogen får ditt företag prioriterad placering i sökresultat, en egen '
                    . 'sida med bilder, tjänster och recensioner, samt ett kontaktformulär direkt till dig.</p>'
                    . '<p>Kontakta oss för att komma igång.</p>',
                'excerpt'      => 'Bli Premium-företag och få fler kunder via Företagskatalogen.',
                'location'     => 'footer',
                'sort_order'   => 0,
                'is_published' => true,
                'published_at' => now(),
            ]
        );

        Page::firstOrCreate(
            ['slug' => 'om-oss'],
            [
                'title'        => 'Om oss',
                'content'      => '<p>Företagskatalogen.se är Sveriges smartaste företagskatalog – vi samlar '
                    . 'information om över en miljon svenska företag på ett ställe.</p>',
                'excerpt'      => 'Om Företagskatalogen.se.',
                'location'     => 'footer',
                'sort_order'   => 1,
                'is_published' => true,
                'published_at' => now(),
            ]
        );
    }
}
```

- [ ] **Step 5: Wire it into `DatabaseSeeder`**

In `database/seeders/DatabaseSeeder.php`, replace the whole file with:
```php
<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@admin.com'],
            [
                'name'     => 'Admin',
                'password' => \Illuminate\Support\Facades\Hash::make('password'),
            ]
        );

        $this->call(PageSeeder::class);
    }
}
```

- [ ] **Step 6: Run test to verify it passes**

Run: `php artisan test --filter=PageSeederTest`
Expected: PASS (3 tests).

- [ ] **Step 7: Commit**

```bash
git add database/factories/PageFactory.php database/seeders/PageSeeder.php \
        database/seeders/DatabaseSeeder.php tests/Feature/PageSeederTest.php
git commit -m "feat: seed for-foretag and om-oss CMS pages as Premium CTA destinations"
```

---

### Task 2: Navbar — wire up real links

**Files:**
- Modify: `resources/views/layouts/app.blade.php`
- Modify: `lang/sv/layout.php`, `lang/en/layout.php`
- Test: `tests/Feature/NavbarLinksTest.php`

The navbar currently has no links besides the logo and language switcher. This adds: Sök företag, Branscher (anchors to the homepage's browse-by-industry block), Om oss, För företag (dropdown, links to the page seeded in Task 1), and styled placeholder links for Favoriter/Logga in (no favorites system or public auth exists — placeholders only, per the spec's scope decision).

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/NavbarLinksTest.php`:
```php
<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NavbarLinksTest extends TestCase
{
    use RefreshDatabase;

    public function test_navbar_shows_the_expected_links(): void
    {
        $response = $this->get('/foretag');

        $response->assertOk();
        $response->assertSee(route('companies.index') . '#industries', false);
        $response->assertSee(route('pages.show', 'om-oss'), false);
        $response->assertSee(route('pages.show', 'for-foretag'), false);
        $response->assertSee(__('layout.nav_favorites'));
        $response->assertSee(__('layout.nav_login'));
    }
}
```

- [ ] **Step 2: Run to verify it fails**

Run: `php artisan test --filter=NavbarLinksTest`
Expected: FAIL — none of these links exist in the navbar yet.

- [ ] **Step 3: Add the lang keys**

In `lang/sv/layout.php`, add these entries right after `'search_placeholder' => 'Företagsnamn, org.nr, ort…',`:
```php
    'nav_industries'      => 'Branscher',
    'nav_about'            => 'Om oss',
    'nav_for_companies'    => 'För företag',
    'nav_favorites'        => 'Favoriter',
    'nav_login'            => 'Logga in',
```

In `lang/en/layout.php`, add right after `'search_placeholder' => 'Company name, org.nr, city…',`:
```php
    'nav_industries'      => 'Industries',
    'nav_about'            => 'About Us',
    'nav_for_companies'    => 'For Businesses',
    'nav_favorites'        => 'Favorites',
    'nav_login'            => 'Log In',
```

- [ ] **Step 4: Update the navbar**

In `resources/views/layouts/app.blade.php`, replace:
```blade
        <div class="collapse navbar-collapse" id="navMain">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
            </ul>

            {{-- Language switcher --}}
            <div class="dropdown">
```
with:
```blade
        <div class="collapse navbar-collapse" id="navMain">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item">
                    <a class="nav-link" href="{{ route('companies.index') }}">{{ __('layout.search_companies') }}</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="{{ route('companies.index') }}#industries">{{ __('layout.nav_industries') }}</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="{{ route('pages.show', 'om-oss') }}">{{ __('layout.nav_about') }}</a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        {{ __('layout.nav_for_companies') }}
                    </a>
                    <ul class="dropdown-menu">
                        <li>
                            <a class="dropdown-item" href="{{ route('pages.show', 'for-foretag') }}">
                                {{ __('layout.nav_for_companies') }}
                            </a>
                        </li>
                    </ul>
                </li>
            </ul>

            <ul class="navbar-nav align-items-lg-center gap-lg-1 me-2">
                <li class="nav-item">
                    <a class="nav-link" href="#" tabindex="-1" aria-disabled="true">
                        <i class="bi bi-heart me-1"></i>{{ __('layout.nav_favorites') }}
                    </a>
                </li>
                <li class="nav-item">
                    <a class="btn btn-sm btn-light fw-semibold" href="#" tabindex="-1" aria-disabled="true">
                        {{ __('layout.nav_login') }}
                    </a>
                </li>
            </ul>

            {{-- Language switcher --}}
            <div class="dropdown">
```

- [ ] **Step 5: Run test to verify it passes**

Run: `php artisan test --filter=NavbarLinksTest`
Expected: PASS.

- [ ] **Step 6: Run the full suite**

Run: `php artisan test`
Expected: all pass except the known pre-existing unrelated `ExampleTest` failure.

- [ ] **Step 7: Commit**

```bash
git add resources/views/layouts/app.blade.php lang/sv/layout.php lang/en/layout.php \
        tests/Feature/NavbarLinksTest.php
git commit -m "feat: wire up real navbar links (search, industries, about, for-companies)"
```

---

### Task 3: Extract shared map partial (refactor, no behavior change)

**Files:**
- Create: `resources/views/companies/partials/_map.blade.php`
- Modify: `resources/views/companies/show-premium.blade.php`
- Test: `tests/Feature/CompanyMapPartialTest.php`

Pure extraction so the free profile (Task 4) can reuse the exact same map markup the Premium template already has, instead of duplicating it. Adds a regression test first (characterizing current behavior), confirms it passes against today's inline markup, then refactors and re-confirms — same pattern used for the gallery/reviews partials in the Premium Profile Redesign sub-project.

- [ ] **Step 1: Write the regression test against current behavior**

Create `tests/Feature/CompanyMapPartialTest.php`:
```php
<?php

namespace Tests\Feature;

use App\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyMapPartialTest extends TestCase
{
    use RefreshDatabase;

    public function test_premium_profile_renders_the_map_with_full_address(): void
    {
        config(['services.google_maps.embed_key' => 'test-key']);

        $company = Company::factory()->premium()->create([
            'street_address' => 'Stortorget 12',
            'postal_code'    => '703 61',
            'city'           => 'Örebro',
        ]);

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertSee(urlencode($company->full_address), false);
        $response->assertSee('Visa större karta');
    }
}
```

- [ ] **Step 2: Run it to verify it passes against today's inline markup**

Run: `php artisan test --filter=CompanyMapPartialTest`
Expected: PASS — this characterizes current behavior before refactoring.

- [ ] **Step 3: Extract the partial**

Create `resources/views/companies/partials/_map.blade.php` (copied verbatim from the current map block in `resources/views/companies/show-premium.blade.php`):
```blade
@if($company->full_address)
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-semibold">
        <i class="bi bi-map me-2 text-primary"></i>Hitta hit
    </div>
    <div class="card-body">
        @if(config('services.google_maps.embed_key'))
        <div class="ratio ratio-16x9 mb-2">
            <iframe src="https://www.google.com/maps/embed/v1/place?key={{ config('services.google_maps.embed_key') }}&q={{ urlencode($company->full_address) }}"
                    style="border:0;" allowfullscreen loading="lazy"></iframe>
        </div>
        @endif
        <p class="small text-muted mb-1">{{ $company->full_address }}</p>
        <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($company->full_address) }}"
           target="_blank" rel="noopener" class="small">
            Visa större karta <i class="bi bi-box-arrow-up-right"></i>
        </a>
    </div>
</div>
@endif
```

- [ ] **Step 4: Replace the inline block in `show-premium.blade.php`**

In `resources/views/companies/show-premium.blade.php`, replace the whole `{{-- Hitta hit --}} ... @endif` block (the one directly following `@include('companies.partials._reviews', ...)`) with:
```blade
{{-- Hitta hit --}}
@include('companies.partials._map', ['company' => $company])
```

- [ ] **Step 5: Run the regression test again to verify it still passes**

Run: `php artisan test --filter=CompanyMapPartialTest`
Expected: PASS — confirms the extraction changed nothing observable.

- [ ] **Step 6: Run the full suite**

Run: `php artisan test`
Expected: all pass except the known pre-existing unrelated `ExampleTest` failure. In particular `PremiumProfileTemplateTest` and `PremiumProfileLeftColumnTest` must still pass unchanged.

- [ ] **Step 7: Commit**

```bash
git add resources/views/companies/partials/_map.blade.php resources/views/companies/show-premium.blade.php \
        tests/Feature/CompanyMapPartialTest.php
git commit -m "refactor: extract shared map partial from the Premium template"
```

---

### Task 4: Free profile — upsell banners, Kategorier card, map, share block

**Files:**
- Create: `resources/views/companies/partials/_share.blade.php`
- Modify: `resources/views/companies/show.blade.php`
- Modify: `lang/sv/companies.php`, `lang/en/companies.php`
- Test: `tests/Feature/FreeProfileUpsellTest.php`

Adds the mockup's missing pieces around the free profile's existing content (financials, gallery, reviews stay exactly as they are). Placement: the two upsell banners go above/below the existing two-column row; Kategorier, the map (reusing Task 3's partial), and the share block are added to the existing right-column (`col-lg-4`) sidebar, after the existing contact-info card.

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/FreeProfileUpsellTest.php`:
```php
<?php

namespace Tests\Feature;

use App\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FreeProfileUpsellTest extends TestCase
{
    use RefreshDatabase;

    public function test_free_profile_shows_upsell_banners_and_read_more_link(): void
    {
        $company = Company::factory()->create();

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertSee(__('companies.upsell_basic_profile'));
        $response->assertSee(__('companies.upsell_bottom_title'));
        $response->assertSee(route('pages.show', 'for-foretag'), false);
    }

    public function test_free_profile_shows_kategorier_card(): void
    {
        $company = Company::factory()->create(['industry_description' => 'VVS & Rör']);

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertSee(__('companies.section_categories'));
        $response->assertSee('VVS &amp; Rör', false);
    }

    public function test_free_profile_shows_share_links(): void
    {
        $company = Company::factory()->create();

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertSee(__('companies.section_share'));
        $response->assertSee('facebook.com/sharer', false);
        $response->assertSee('linkedin.com/sharing', false);
    }

    public function test_premium_profile_does_not_show_the_free_tier_share_block(): void
    {
        $company = Company::factory()->premium()->create();

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertDontSee(__('companies.section_share'));
    }
}
```

- [ ] **Step 2: Run to verify it fails**

Run: `php artisan test --filter=FreeProfileUpsellTest`
Expected: FAIL — none of these sections exist in `show.blade.php` yet.

- [ ] **Step 3: Add the lang keys**

In `lang/sv/companies.php`, add after `'badge_highlighted' => 'Utvald',`:
```php
    'upsell_basic_profile' => 'Detta är en grundläggande företagsprofil. Vill du synas mer? Uppgradera till Premium för att visa mer information, bilder och tjänster.',
    'upsell_read_more'     => 'Läs mer om Premium',
    'upsell_bottom_title'  => 'Vill du synas mer?',
    'upsell_bottom_desc'   => 'Uppgradera till Premium och få fler besökare, bättre synlighet och möjlighet att visa mer om ditt företag.',
    'section_categories'   => 'Kategorier',
    'section_share'        => 'Dela företaget',
    'share_facebook'       => 'Dela på Facebook',
    'share_linkedin'       => 'Dela på LinkedIn',
    'share_email'          => 'Dela via e-post',
```
In `lang/en/companies.php`, add after `'badge_highlighted' => 'Featured',`:
```php
    'upsell_basic_profile' => 'This is a basic company profile. Want more visibility? Upgrade to Premium to show more information, photos and services.',
    'upsell_read_more'     => 'Read more about Premium',
    'upsell_bottom_title'  => 'Want more visibility?',
    'upsell_bottom_desc'   => 'Upgrade to Premium and get more visitors, better visibility, and the ability to show more about your business.',
    'section_categories'   => 'Categories',
    'section_share'        => 'Share this company',
    'share_facebook'       => 'Share on Facebook',
    'share_linkedin'       => 'Share on LinkedIn',
    'share_email'          => 'Share via email',
```

- [ ] **Step 4: Create the share partial**

Create `resources/views/companies/partials/_share.blade.php`:
```blade
<div class="card border-0 shadow-sm mb-3">
    <div class="card-header bg-white fw-semibold">
        <i class="bi bi-share me-2 text-primary"></i>{{ __('companies.section_share') }}
    </div>
    <div class="card-body d-flex gap-2">
        <a class="btn btn-outline-primary rounded-circle d-flex align-items-center justify-content-center"
           style="width:40px;height:40px;"
           href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(url()->current()) }}"
           target="_blank" rel="noopener" aria-label="{{ __('companies.share_facebook') }}">
            <i class="bi bi-facebook"></i>
        </a>
        <a class="btn btn-outline-primary rounded-circle d-flex align-items-center justify-content-center"
           style="width:40px;height:40px;"
           href="https://www.linkedin.com/sharing/share-offsite/?url={{ urlencode(url()->current()) }}"
           target="_blank" rel="noopener" aria-label="{{ __('companies.share_linkedin') }}">
            <i class="bi bi-linkedin"></i>
        </a>
        <a class="btn btn-outline-secondary rounded-circle d-flex align-items-center justify-content-center"
           style="width:40px;height:40px;"
           href="mailto:?subject={{ urlencode($company->company_name) }}&body={{ urlencode(url()->current()) }}"
           aria-label="{{ __('companies.share_email') }}">
            <i class="bi bi-envelope"></i>
        </a>
    </div>
</div>
```

- [ ] **Step 5: Add the top banner**

In `resources/views/companies/show.blade.php`, replace:
```blade
    <div class="row g-4">

        {{-- Left: main info --}}
        <div class="col-lg-8">
```
with:
```blade
    {{-- Upsell banner (top) --}}
    <div class="alert border-0 shadow-sm mb-4 d-flex justify-content-between align-items-center flex-wrap gap-2"
         style="background:#eef6fc;">
        <div class="d-flex align-items-start gap-2">
            <i class="bi bi-info-circle text-primary mt-1"></i>
            <span class="small">{{ __('companies.upsell_basic_profile') }}</span>
        </div>
        <a href="{{ route('pages.show', 'for-foretag') }}" class="btn btn-primary btn-sm text-nowrap">
            {{ __('companies.upsell_read_more') }}
        </a>
    </div>

    <div class="row g-4">

        {{-- Left: main info --}}
        <div class="col-lg-8">
```

- [ ] **Step 6: Add Kategorier, map, and share to the right column**

In `resources/views/companies/show.blade.php`, replace:
```blade
                    @if($company->registered_date)
                    <li class="list-group-item">
                        <i class="bi bi-calendar me-2 text-muted"></i>
                        {{ __('companies.registered') }}: {{ $company->registered_date->format('Y-m-d') }}
                    </li>
                    @endif
                </ul>
            </div>
        </div>

    </div>
</div>
@endsection
```
with:
```blade
                    @if($company->registered_date)
                    <li class="list-group-item">
                        <i class="bi bi-calendar me-2 text-muted"></i>
                        {{ __('companies.registered') }}: {{ $company->registered_date->format('Y-m-d') }}
                    </li>
                    @endif
                </ul>
            </div>

            {{-- Kategorier --}}
            @if($company->industry_description)
            <div class="card shadow-sm border-0 mb-3">
                <div class="card-header bg-white fw-semibold">{{ __('companies.section_categories') }}</div>
                <div class="card-body">
                    <span class="badge rounded-pill" style="background:rgba(0,91,154,.1);color:var(--brand-blue);">
                        {{ $company->industry_description }}
                    </span>
                </div>
            </div>
            @endif

            {{-- Hitta hit --}}
            @include('companies.partials._map', ['company' => $company])

            {{-- Dela företaget --}}
            @include('companies.partials._share', ['company' => $company])
        </div>

    </div>

    {{-- Upsell banner (bottom) --}}
    <div class="card border-0 shadow-sm mb-4 mt-4" style="background:#eef6fc;">
        <div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-gem text-primary fs-4"></i>
                <div>
                    <div class="fw-semibold">{{ __('companies.upsell_bottom_title') }}</div>
                    <div class="small text-muted">{{ __('companies.upsell_bottom_desc') }}</div>
                </div>
            </div>
            <a href="{{ route('pages.show', 'for-foretag') }}" class="btn btn-primary text-nowrap">
                {{ __('companies.upsell_read_more') }}
            </a>
        </div>
    </div>
</div>
@endsection
```

- [ ] **Step 7: Run test to verify it passes**

Run: `php artisan test --filter=FreeProfileUpsellTest`
Expected: PASS (4 tests).

- [ ] **Step 8: Run the full suite**

Run: `php artisan test`
Expected: all pass except the known pre-existing unrelated `ExampleTest` failure. In particular `CompanySearchControllerTest` and `CompanyShowPagePartialsTest` must still pass unchanged.

- [ ] **Step 9: Commit**

```bash
git add resources/views/companies/partials/_share.blade.php resources/views/companies/show.blade.php \
        lang/sv/companies.php lang/en/companies.php tests/Feature/FreeProfileUpsellTest.php
git commit -m "feat: add upsell banners, categories card, map, and share block to free profile"
```

---

### Task 5: Similar companies section

**Files:**
- Modify: `app/Http/Controllers/CompanyController.php`
- Modify: `resources/views/companies/show.blade.php`
- Modify: `lang/sv/companies.php`, `lang/en/companies.php`
- Test: `tests/Feature/SimilarCompaniesTest.php`

Matches on `industry_classification` + `city`, excluding the current company, up to 5, falling back to same-industry-any-city when fewer than 5 in-city matches exist. Computed unconditionally in `show()` (cheap, indexed columns) but only rendered by the free template — the Premium template ignores the extra `$similar` variable.

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/SimilarCompaniesTest.php`:
```php
<?php

namespace Tests\Feature;

use App\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SimilarCompaniesTest extends TestCase
{
    use RefreshDatabase;

    public function test_shows_same_industry_and_city_matches(): void
    {
        $company = Company::factory()->create([
            'company_name'             => 'Huvudbolaget AB',
            'industry_classification'  => 'Målare',
            'city'                     => 'Västerås',
        ]);

        Company::factory()->create([
            'company_name'             => 'Måleri Västerås AB',
            'industry_classification'  => 'Målare',
            'city'                     => 'Västerås',
        ]);

        Company::factory()->create([
            'company_name'             => 'Måleri Göteborg AB',
            'industry_classification'  => 'Målare',
            'city'                     => 'Göteborg',
        ]);

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertSee('Måleri Västerås AB');
        $response->assertDontSee('Måleri Göteborg AB');
    }

    public function test_falls_back_to_same_industry_any_city_when_fewer_than_five_in_city_matches(): void
    {
        $company = Company::factory()->create([
            'company_name'            => 'Huvudbolaget AB',
            'industry_classification' => 'Målare',
            'city'                    => 'Västerås',
        ]);

        Company::factory()->create([
            'company_name'            => 'Målarfirman i Uppsala AB',
            'industry_classification' => 'Målare',
            'city'                    => 'Uppsala',
        ]);

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertSee('Målarfirman i Uppsala AB');
    }

    public function test_similar_companies_section_is_omitted_when_no_matches_exist(): void
    {
        $company = Company::factory()->create([
            'company_name'             => 'Ensamt Bolag AB',
            'industry_classification'  => 'Helt Unik Bransch XYZ',
        ]);

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertDontSee(__('companies.similar_companies_title', ['city' => $company->city]));
    }
}
```

- [ ] **Step 2: Run to verify it fails**

Run: `php artisan test --filter=SimilarCompaniesTest`
Expected: FAIL — `$similar` isn't computed or rendered yet.

- [ ] **Step 3: Add the lang keys**

In `lang/sv/companies.php`, add after the keys from Task 4:
```php
    'similar_companies_title' => 'Liknande företag i :city',
    'similar_view_profile'    => 'Visa profil',
```
In `lang/en/companies.php`:
```php
    'similar_companies_title' => 'Similar companies in :city',
    'similar_view_profile'    => 'View profile',
```

- [ ] **Step 4: Update the controller**

In `app/Http/Controllers/CompanyController.php`, replace the `show` method:
```php
    public function show(string $slug)
    {
        $company = Company::active()
            ->where('slug', $slug)
            ->with(['financials', 'images', 'approvedReviews', 'openingHours', 'socials', 'services', 'certifications', 'faqs'])
            ->firstOrFail();

        $view = $company->is_premium ? 'companies.show-premium' : 'companies.show';

        return view($view, compact('company'));
    }
```
with:
```php
    public function show(string $slug)
    {
        $company = Company::active()
            ->where('slug', $slug)
            ->with(['financials', 'images', 'approvedReviews', 'openingHours', 'socials', 'services', 'certifications', 'faqs'])
            ->firstOrFail();

        $view = $company->is_premium ? 'companies.show-premium' : 'companies.show';

        $similar = $this->similarCompanies($company);

        return view($view, compact('company', 'similar'));
    }

    private function similarCompanies(Company $company)
    {
        $sameCity = Company::active()
            ->where('id', '!=', $company->id)
            ->where('industry_classification', $company->industry_classification)
            ->where('city', $company->city)
            ->limit(5)
            ->get();

        if ($sameCity->count() >= 5) {
            return $sameCity;
        }

        $more = Company::active()
            ->where('id', '!=', $company->id)
            ->where('industry_classification', $company->industry_classification)
            ->whereNotIn('id', $sameCity->pluck('id'))
            ->limit(5 - $sameCity->count())
            ->get();

        return $sameCity->concat($more)->values();
    }
```

- [ ] **Step 5: Add the view section**

In `resources/views/companies/show.blade.php`, replace the final lines:
```blade
    </div>

    {{-- Upsell banner (bottom) --}}
```
with:
```blade
    </div>

    {{-- Liknande företag --}}
    @if($similar->isNotEmpty())
    <div class="mt-4">
        <h5 class="fw-semibold mb-3">{{ __('companies.similar_companies_title', ['city' => $company->city]) }}</h5>
        <div class="row g-3">
            @foreach($similar as $s)
            <div class="col-6 col-md-4 col-lg-3">
                <div class="card h-100 shadow-sm border-0">
                    <div class="card-body text-center">
                        <div class="rounded-circle bg-light mx-auto mb-2 d-flex align-items-center justify-content-center"
                             style="width:48px;height:48px;">
                            <i class="bi bi-building text-muted"></i>
                        </div>
                        <div class="fw-semibold small">{{ $s->company_name }}</div>
                        <div class="text-muted small mb-2">
                            {{ $s->industry_classification }}<br>{{ $s->city }}
                        </div>
                        <a href="{{ route('companies.show', $s->slug) }}" class="btn btn-sm btn-outline-primary w-100">
                            {{ __('companies.similar_view_profile') }}
                        </a>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- Upsell banner (bottom) --}}
```

- [ ] **Step 6: Run test to verify it passes**

Run: `php artisan test --filter=SimilarCompaniesTest`
Expected: PASS (3 tests).

- [ ] **Step 7: Run the full suite**

Run: `php artisan test`
Expected: all pass except the known pre-existing unrelated `ExampleTest` failure.

- [ ] **Step 8: Commit**

```bash
git add app/Http/Controllers/CompanyController.php resources/views/companies/show.blade.php \
        lang/sv/companies.php lang/en/companies.php tests/Feature/SimilarCompaniesTest.php
git commit -m "feat: add similar-companies section to the free profile"
```

---

### Task 6: Homepage redesign — hero band, popular searches, premium spotlight, nearby-you

**Files:**
- Modify: `app/Http/Controllers/CompanyController.php`
- Modify: `resources/views/companies/index.blade.php`
- Modify: `lang/sv/companies.php`, `lang/en/companies.php`
- Test: `tests/Feature/HomepageLandingContentTest.php`

Adds a new `trade` query param (a plain `industry_classification LIKE` filter, mirroring the existing "plain browse by county" bypass already in `index()` — no smart tiered search involved) so the homepage's popular-search pills and nearby-you tiles link to real, working filters instead of guessing exact SNI codes. Replaces the three "intent" cards with: a dark hero band (restyled existing search form + example pills + live company count), a fixed 10-item popular-searches icon grid, a "Premium-företag just nu" spotlight (4 random active premium companies), and a "Företag nära dig" section (default city + manual switch, per-trade counts for that city). Browse-by-county / browse-by-industry blocks are kept as-is functionally, just get an `id="industries"` anchor (used by the new navbar link from Task 2) and are otherwise untouched — see the plan note below on why they aren't restyled into icon tiles like the mockup.

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/HomepageLandingContentTest.php`:
```php
<?php

namespace Tests\Feature;

use App\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomepageLandingContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_shows_popular_searches_and_company_count(): void
    {
        Company::factory()->create();

        $response = $this->get('/foretag');

        $response->assertOk();
        $response->assertSee(__('companies.popular_searches_title'));
        $response->assertSee(__('companies.trade_electrician'));
        $response->assertSee(__('companies.companies_in_database', ['count' => '1']));
    }

    public function test_landing_page_shows_premium_spotlight_when_premium_companies_exist(): void
    {
        $premium = Company::factory()->premium()->create(['company_name' => 'Spotlight AB']);

        $response = $this->get('/foretag');

        $response->assertOk();
        $response->assertSee(__('companies.premium_spotlight_title'));
        $response->assertSee('Spotlight AB');
    }

    public function test_nearby_section_defaults_to_stockholm_and_shows_counts(): void
    {
        Company::factory()->create([
            'city'                     => 'Stockholm',
            'industry_classification'  => 'Elektriker',
        ]);

        $response = $this->get('/foretag');

        $response->assertOk();
        $response->assertSee('Stockholm');
        $response->assertSee(__('companies.nearby_title'));
    }

    public function test_nearby_city_switch_changes_displayed_city(): void
    {
        Company::factory()->create(['city' => 'Göteborg']);

        $response = $this->get('/foretag?nearby_city=Göteborg');

        $response->assertOk();
        $response->assertSee('Göteborg');
    }

    public function test_trade_pill_filters_by_industry_classification(): void
    {
        Company::factory()->create([
            'company_name'             => 'Anders Elektriker AB',
            'industry_classification'  => 'Elektriker',
        ]);
        Company::factory()->create([
            'company_name'             => 'Ett Måleri AB',
            'industry_classification'  => 'Målare',
        ]);

        $response = $this->get('/foretag?' . http_build_query(['trade' => 'Elektriker']));

        $response->assertOk();
        $response->assertSee('Anders Elektriker AB');
        $response->assertDontSee('Ett Måleri AB');
    }

    public function test_search_results_view_does_not_show_landing_only_sections(): void
    {
        Company::factory()->create(['company_name' => 'Sökt Bolag AB']);

        $response = $this->get('/foretag?' . http_build_query(['q' => 'Sökt Bolag']));

        $response->assertOk();
        $response->assertDontSee(__('companies.popular_searches_title'));
    }
}
```

- [ ] **Step 2: Run to verify it fails**

Run: `php artisan test --filter=HomepageLandingContentTest`
Expected: FAIL — `trade` param isn't handled, and none of the new sections exist yet.

- [ ] **Step 3: Add the lang keys**

In `lang/sv/companies.php`, add after the keys from Task 5:
```php
    'homepage_title'           => 'Sveriges smartaste företagskatalog',
    'homepage_subtitle'        => 'Hitta företag, tjänster och experter över hela Sverige',
    'example_label'            => 'Exempel:',
    'companies_in_database'    => ':count+ företag i databasen',
    'popular_searches_title'   => 'Populära sökningar',
    'premium_spotlight_title'  => 'Premium-företag just nu',
    'nearby_title'             => 'Företag nära dig',
    'companies_suffix'         => 'företag',
    'cta_call_short'           => 'Ring nu',
    'trade_electrician'        => 'Elektriker',
    'trade_painter'            => 'Målare',
    'trade_plumber'            => 'Rörmokare',
    'trade_car_repair'         => 'Bilverkstäder',
    'trade_hairdresser'        => 'Frisörer',
    'trade_restaurant'         => 'Restauranger',
    'trade_dentist'            => 'Tandläkare',
    'trade_lawyer'             => 'Advokater',
    'trade_moving'             => 'Flyttfirmor',
    'trade_accounting'         => 'Redovisningsbyråer',
```
In `lang/en/companies.php`:
```php
    'homepage_title'           => 'Sweden\'s Smartest Business Directory',
    'homepage_subtitle'        => 'Find companies, services and experts across Sweden',
    'example_label'            => 'Examples:',
    'companies_in_database'    => ':count+ companies in the database',
    'popular_searches_title'   => 'Popular Searches',
    'premium_spotlight_title'  => 'Premium Companies Right Now',
    'nearby_title'             => 'Companies Near You',
    'companies_suffix'         => 'companies',
    'cta_call_short'           => 'Call now',
    'trade_electrician'        => 'Electricians',
    'trade_painter'            => 'Painters',
    'trade_plumber'            => 'Plumbers',
    'trade_car_repair'         => 'Car Repair Shops',
    'trade_hairdresser'        => 'Hairdressers',
    'trade_restaurant'         => 'Restaurants',
    'trade_dentist'            => 'Dentists',
    'trade_lawyer'             => 'Lawyers',
    'trade_moving'             => 'Moving Companies',
    'trade_accounting'         => 'Accounting Firms',
```

- [ ] **Step 4: Update the controller**

In `app/Http/Controllers/CompanyController.php`, add this constant right after the class opening brace:
```php
    private const DEFAULT_NEARBY_CITY = 'Stockholm';

    private const POPULAR_TRADES = [
        ['keyword' => 'Elektriker',  'lang_key' => 'trade_electrician', 'icon' => 'bi-lightning-charge'],
        ['keyword' => 'Målare',      'lang_key' => 'trade_painter',     'icon' => 'bi-brush'],
        ['keyword' => 'Rörmokare',   'lang_key' => 'trade_plumber',     'icon' => 'bi-droplet'],
        ['keyword' => 'Bilverkstad', 'lang_key' => 'trade_car_repair',  'icon' => 'bi-car-front'],
        ['keyword' => 'Frisör',      'lang_key' => 'trade_hairdresser', 'icon' => 'bi-scissors'],
        ['keyword' => 'Restaurang',  'lang_key' => 'trade_restaurant',  'icon' => 'bi-cup-hot'],
        ['keyword' => 'Tandläkare',  'lang_key' => 'trade_dentist',     'icon' => 'bi-emoji-smile'],
        ['keyword' => 'Advokat',     'lang_key' => 'trade_lawyer',      'icon' => 'bi-briefcase'],
        ['keyword' => 'Flyttfirma',  'lang_key' => 'trade_moving',      'icon' => 'bi-truck'],
        ['keyword' => 'Redovisning', 'lang_key' => 'trade_accounting',  'icon' => 'bi-calculator'],
    ];
```

Replace the `index` method:
```php
    public function index(Request $request, CompanySearchService $searchService)
    {
        $search   = trim($request->input('q', ''));
        $county   = $request->input('county');
        $industry = $request->input('industry');
        $city     = $request->input('city');

        $isSearching = $search !== '' || $county !== null || $industry !== null || $city !== null;

        // Cache dropdown data — scans 575K rows, changes only on import
        $counties = Cache::remember('companies:counties', 3600, fn() =>
            Company::active()->distinct()->orderBy('county')->pluck('county')->filter()->values()
        );

        $industries = Cache::remember('companies:industries', 3600, fn() =>
            Company::active()->distinct()->orderBy('industry_classification')
                   ->pluck('industry_classification', 'sni_code')->filter()
        );

        $tiers               = [];
        $noExactMatchMessage = null;

        if ($isSearching) {
            if ($county !== null && $city === null && $industry === null && $search === '') {
                // Plain "browse by county" pill click — no smart search involved.
                $query = Company::active()->where('county', $county);

                $companies = $query->prioritised()->paginate(20)->withQueryString();

                $tiers = [[
                    'key'       => 'exact',
                    'title'     => "Företag i {$county}",
                    'companies' => $companies,
                ]];
            } else {
                $result              = $searchService->search($search, $city, $industry, (int) $request->input('page', 1), $county);
                $tiers               = $result['tiers'];
                $noExactMatchMessage = $result['no_exact_match_message'];
            }
        }

        $exactTier = collect($tiers)->firstWhere('key', 'exact');

        if ($exactTier) {
            $exactTier['companies']->withQueryString();
        }

        return view('companies.index', compact('tiers', 'counties', 'industries', 'isSearching', 'noExactMatchMessage', 'exactTier'));
    }
```
with:
```php
    public function index(Request $request, CompanySearchService $searchService)
    {
        $search   = trim($request->input('q', ''));
        $county   = $request->input('county');
        $industry = $request->input('industry');
        $city     = $request->input('city');
        $trade    = trim($request->input('trade', ''));

        $isSearching = $search !== '' || $county !== null || $industry !== null || $city !== null || $trade !== '';

        // Cache dropdown data — scans 575K rows, changes only on import
        $counties = Cache::remember('companies:counties', 3600, fn() =>
            Company::active()->distinct()->orderBy('county')->pluck('county')->filter()->values()
        );

        $industries = Cache::remember('companies:industries', 3600, fn() =>
            Company::active()->distinct()->orderBy('industry_classification')
                   ->pluck('industry_classification', 'sni_code')->filter()
        );

        $tiers               = [];
        $noExactMatchMessage = null;

        if ($isSearching) {
            if ($trade !== '') {
                // Popular-search / nearby-you pill click — a plain industry-description
                // text filter, no smart tiered search involved (mirrors the county bypass below).
                $query = Company::active()->where('industry_classification', 'like', "%{$trade}%");
                if ($city !== null) {
                    $query->where('city', $city);
                }

                $companies = $query->prioritised()->paginate(20)->withQueryString();

                $tiers = [[
                    'key'       => 'exact',
                    'title'     => $city ? "Företag inom {$trade} i {$city}" : "Företag inom {$trade}",
                    'companies' => $companies,
                ]];
            } elseif ($county !== null && $city === null && $industry === null && $search === '') {
                // Plain "browse by county" pill click — no smart search involved.
                $query = Company::active()->where('county', $county);

                $companies = $query->prioritised()->paginate(20)->withQueryString();

                $tiers = [[
                    'key'       => 'exact',
                    'title'     => "Företag i {$county}",
                    'companies' => $companies,
                ]];
            } else {
                $result              = $searchService->search($search, $city, $industry, (int) $request->input('page', 1), $county);
                $tiers               = $result['tiers'];
                $noExactMatchMessage = $result['no_exact_match_message'];
            }
        }

        $exactTier = collect($tiers)->firstWhere('key', 'exact');

        if ($exactTier) {
            $exactTier['companies']->withQueryString();
        }

        $companiesCount   = null;
        $premiumSpotlight = collect();
        $nearbyCity       = null;
        $nearbyCounts     = collect();

        if (! $isSearching) {
            $companiesCount = Cache::remember('companies:active-count', 3600, fn() =>
                Company::active()->count()
            );

            $premiumSpotlight = Company::active()->where('is_premium', true)->inRandomOrder()->take(4)->get();

            $nearbyCity = $request->input('nearby_city', self::DEFAULT_NEARBY_CITY);

            $nearbyCounts = collect(self::POPULAR_TRADES)->take(6)->map(fn($t) => [
                'keyword'  => $t['keyword'],
                'lang_key' => $t['lang_key'],
                'icon'     => $t['icon'],
                'count'    => Company::active()
                    ->where('city', $nearbyCity)
                    ->where('industry_classification', 'like', "%{$t['keyword']}%")
                    ->count(),
            ]);
        }

        $popularTrades = self::POPULAR_TRADES;

        return view('companies.index', compact(
            'tiers', 'counties', 'industries', 'isSearching', 'noExactMatchMessage', 'exactTier',
            'companiesCount', 'premiumSpotlight', 'nearbyCity', 'nearbyCounts', 'popularTrades'
        ));
    }
```

- [ ] **Step 5: Remove the old intent cards**

The design replaces the three "intent" cards (lookup/finance/local) with the new popular-searches grid — they need to come out first, or both would render side by side. In `resources/views/companies/index.blade.php`, replace:
```blade
    @else
    {{-- ── LANDING CONTENT (no search active) ────────────────────────── --}}

    {{-- Quick-start intent cards --}}
    <div class="row g-3 mb-5">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100" style="border-left:4px solid var(--brand-blue) !important;">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <div class="rounded-2 d-flex align-items-center justify-content-center flex-shrink-0"
                             style="width:40px;height:40px;background:rgba(0,91,154,.1)">
                            <i class="bi bi-building-check" style="color:var(--brand-blue);font-size:1.1rem;"></i>
                        </div>
                        <h6 class="fw-bold mb-0">{{ __('companies.intent_lookup_title') }}</h6>
                    </div>
                    <p class="text-muted small mb-3">{{ __('companies.intent_lookup_desc') }}</p>
                    <div class="d-flex flex-wrap gap-1">
                        <a href="{{ route('companies.index', ['q' => 'IKEA']) }}" class="badge rounded-pill text-decoration-none" style="background:rgba(0,91,154,.1);color:var(--brand-blue);">IKEA</a>
                        <a href="{{ route('companies.index', ['q' => 'Volvo']) }}" class="badge rounded-pill text-decoration-none" style="background:rgba(0,91,154,.1);color:var(--brand-blue);">Volvo</a>
                        <a href="{{ route('companies.index', ['q' => 'Ericsson']) }}" class="badge rounded-pill text-decoration-none" style="background:rgba(0,91,154,.1);color:var(--brand-blue);">Ericsson</a>
                        <a href="{{ route('companies.index', ['q' => 'H&M']) }}" class="badge rounded-pill text-decoration-none" style="background:rgba(0,91,154,.1);color:var(--brand-blue);">H&amp;M</a>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100" style="border-left:4px solid #198754 !important;">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <div class="rounded-2 d-flex align-items-center justify-content-center flex-shrink-0"
                             style="width:40px;height:40px;background:rgba(25,135,84,.1)">
                            <i class="bi bi-graph-up-arrow" style="color:#198754;font-size:1.1rem;"></i>
                        </div>
                        <h6 class="fw-bold mb-0">{{ __('companies.intent_finance_title') }}</h6>
                    </div>
                    <p class="text-muted small mb-3">{{ __('companies.intent_finance_desc') }}</p>
                    <div class="d-flex flex-wrap gap-1">
                        <a href="{{ route('companies.index', ['q' => 'Volvo']) }}" class="badge rounded-pill text-decoration-none" style="background:rgba(25,135,84,.1);color:#198754;">{{ __('companies.fin_tag_revenue') }}</a>
                        <a href="{{ route('companies.index', ['q' => 'Scania']) }}" class="badge rounded-pill text-decoration-none" style="background:rgba(25,135,84,.1);color:#198754;">{{ __('companies.fin_tag_profit') }}</a>
                        <a href="{{ route('companies.index', ['q' => 'Ericsson']) }}" class="badge rounded-pill text-decoration-none" style="background:rgba(25,135,84,.1);color:#198754;">{{ __('companies.fin_tag_equity') }}</a>
                        <a href="{{ route('companies.index', ['q' => 'Skanska']) }}" class="badge rounded-pill text-decoration-none" style="background:rgba(25,135,84,.1);color:#198754;">{{ __('companies.fin_tag_employees') }}</a>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm h-100" style="border-left:4px solid var(--brand-yellow) !important;">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <div class="rounded-2 d-flex align-items-center justify-content-center flex-shrink-0"
                             style="width:40px;height:40px;background:rgba(255,205,0,.15)">
                            <i class="bi bi-map" style="color:#b8960a;font-size:1.1rem;"></i>
                        </div>
                        <h6 class="fw-bold mb-0">{{ __('companies.intent_local_title') }}</h6>
                    </div>
                    <p class="text-muted small mb-3">{{ __('companies.intent_local_desc') }}</p>
                    <div class="d-flex flex-wrap gap-1">
                        <a href="{{ route('companies.index', ['county' => 'Stockholms län']) }}" class="badge rounded-pill text-decoration-none" style="background:rgba(255,205,0,.15);color:#b8960a;">Stockholm</a>
                        <a href="{{ route('companies.index', ['county' => 'Västra Götalands län']) }}" class="badge rounded-pill text-decoration-none" style="background:rgba(255,205,0,.15);color:#b8960a;">Göteborg</a>
                        <a href="{{ route('companies.index', ['county' => 'Skåne län']) }}" class="badge rounded-pill text-decoration-none" style="background:rgba(255,205,0,.15);color:#b8960a;">Skåne</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Browse by county --}}
    <h5 class="fw-semibold mb-3">{{ __('companies.browse_county') }}</h5>
```
with:
```blade
    @else
    {{-- ── LANDING CONTENT (no search active) ────────────────────────── --}}

    {{-- Browse by county --}}
    <h5 class="fw-semibold mb-3">{{ __('companies.browse_county') }}</h5>
```
(This deletes the three intent cards only — the `@else`, the section comment, and the "Browse by county" heading that immediately follows are kept untouched, just moved directly next to each other.)

- [ ] **Step 6: Rewrite the homepage landing section of `index.blade.php`**

In `resources/views/companies/index.blade.php`, replace:
```blade
    {{-- Hero / search --}}
    <div class="row justify-content-center mb-4">
        <div class="col-lg-8 text-center py-4">
            <img src="{{ asset('images/logo1.png') }}" alt="Logo" style="height:130px; width:auto;">
        </div>
    </div>

    {{-- Filters --}}
    <form method="GET" action="{{ route('companies.index') }}" class="card shadow-sm mb-4">
        <div class="card-body">
```
with:
```blade
    {{-- Hero / search --}}
    @if(!$isSearching)
    <div class="rounded-4 mb-0 position-relative overflow-hidden text-white text-center"
         style="background: linear-gradient(rgba(10,20,40,.6), rgba(10,20,40,.6)), var(--brand-dark); min-height:280px;">
        <div class="p-4 p-md-5">
            <h1 class="fw-bold mb-2" style="font-size:2.1rem;">{{ __('companies.homepage_title') }}</h1>
            <p class="text-white-50 mb-0">{{ __('companies.homepage_subtitle') }}</p>
        </div>
    </div>
    @else
    <div class="row justify-content-center mb-4">
        <div class="col-lg-8 text-center py-4">
            <img src="{{ asset('images/logo1.png') }}" alt="Logo" style="height:130px; width:auto;">
        </div>
    </div>
    @endif

    {{-- Filters --}}
    <form method="GET" action="{{ route('companies.index') }}"
          class="card shadow-sm mb-4 @if(!$isSearching) mx-auto position-relative mt-n5 @endif"
          style="@if(!$isSearching) max-width:900px; z-index:2; @endif">
        <div class="card-body">
```

Then, still in `resources/views/companies/index.blade.php`, replace:
```blade
    @if($isSearching)
    {{-- ── SEARCH RESULTS (tiered) ───────────────────────────────────── --}}
```
with:
```blade
    @if(!$isSearching)
    <div class="d-flex flex-wrap justify-content-center align-items-center gap-2 mb-2">
        <span class="small text-muted">{{ __('companies.example_label') }}</span>
        @foreach(['Målare', 'Elektriker', 'Restauranger', 'Bilverkstäder'] as $example)
        <a href="{{ route('companies.index', ['trade' => $example]) }}"
           class="badge rounded-pill text-decoration-none"
           style="background:rgba(0,91,154,.1);color:var(--brand-blue);">{{ $example }}</a>
        @endforeach
    </div>
    @if($companiesCount)
    <p class="text-center small text-muted mb-5">
        <i class="bi bi-check-circle-fill text-success me-1"></i>
        {{ __('companies.companies_in_database', ['count' => number_format($companiesCount, 0, ',', ' ')]) }}
    </p>
    @endif

    {{-- Populära sökningar --}}
    <h5 class="fw-semibold mb-3 text-center">{{ __('companies.popular_searches_title') }}</h5>
    <div class="row g-3 mb-5">
        @foreach($popularTrades as $trade)
        <div class="col-6 col-md-4 col-lg-2">
            <a href="{{ route('companies.index', ['trade' => $trade['keyword']]) }}" class="text-decoration-none">
                <div class="card border-0 shadow-sm h-100 py-3 text-center">
                    <i class="bi {{ $trade['icon'] }} text-primary fs-3 mb-2"></i>
                    <div class="small fw-semibold text-dark">{{ __('companies.' . $trade['lang_key']) }}</div>
                </div>
            </a>
        </div>
        @endforeach
    </div>

    {{-- Premium-företag just nu --}}
    @if($premiumSpotlight->isNotEmpty())
    <h5 class="fw-semibold mb-3">{{ __('companies.premium_spotlight_title') }}</h5>
    <div class="row g-3 mb-5">
        @foreach($premiumSpotlight as $spotlightCompany)
        <div class="col-md-6 col-lg-3">
            <div class="card h-100 shadow-sm border-0">
                <div class="card-body">
                    <span class="badge badge-premium mb-2"><i class="bi bi-star-fill me-1"></i>{{ __('companies.badge_premium') }}</span>
                    <h6 class="fw-semibold">{{ $spotlightCompany->company_name }}</h6>
                    <div class="small text-muted mb-2">
                        {{ $spotlightCompany->industry_description }}
                        @if($spotlightCompany->city)<br><i class="bi bi-geo-alt me-1"></i>{{ $spotlightCompany->city }}@endif
                    </div>
                    <div class="d-flex gap-2">
                        @if($spotlightCompany->phone)
                        <a href="tel:{{ $spotlightCompany->phone }}" class="btn btn-sm btn-outline-primary flex-fill">
                            {{ __('companies.cta_call_short') }}
                        </a>
                        @endif
                        <a href="{{ route('companies.show', $spotlightCompany->slug) }}" class="btn btn-sm btn-primary flex-fill">
                            {{ __('companies.similar_view_profile') }}
                        </a>
                    </div>
                </div>
            </div>
        </div>
        @endforeach
    </div>
    @endif

    {{-- Företag nära dig --}}
    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
        <h5 class="fw-semibold mb-0">{{ __('companies.nearby_title') }} <span class="text-primary">{{ $nearbyCity }}</span></h5>
        <form method="GET" action="{{ route('companies.index') }}">
            <select name="nearby_city" class="form-select form-select-sm" onchange="this.form.submit()" style="width:auto;">
                @foreach(['Stockholm', 'Göteborg', 'Malmö', 'Uppsala', 'Örebro', 'Västerås'] as $cityOption)
                <option value="{{ $cityOption }}" @selected($nearbyCity === $cityOption)>{{ $cityOption }}</option>
                @endforeach
            </select>
        </form>
    </div>
    <div class="row g-3 mb-5">
        @foreach($nearbyCounts as $trade)
        <div class="col-6 col-md-4 col-lg-2">
            <a href="{{ route('companies.index', ['trade' => $trade['keyword'], 'city' => $nearbyCity]) }}" class="text-decoration-none">
                <div class="card border-0 shadow-sm h-100 text-center py-3">
                    <i class="bi {{ $trade['icon'] }} text-primary fs-4 mb-2"></i>
                    <div class="small fw-semibold text-dark">{{ __('companies.' . $trade['lang_key']) }}</div>
                    <div class="small text-muted">{{ $trade['count'] }} {{ __('companies.companies_suffix') }}</div>
                </div>
            </a>
        </div>
        @endforeach
    </div>
    @endif

    @if($isSearching)
    {{-- ── SEARCH RESULTS (tiered) ───────────────────────────────────── --}}
```

- [ ] **Step 7: Add the `id="industries"` anchor and the bottom CTA banner**

In `resources/views/companies/index.blade.php`, replace:
```blade
    {{-- Popular industries --}}
    <h5 class="fw-semibold mb-3">{{ __('companies.browse_industry') }}</h5>
    <div class="d-flex flex-wrap gap-2 mb-5">
        @foreach($industries->take(20) as $sni => $label)
        <a href="{{ route('companies.index', ['industry' => $sni]) }}"
           class="btn btn-sm rounded-pill"
           style="background:var(--brand-blue);color:#fff;border:none;">
            <i class="bi bi-briefcase me-1"></i>{{ $label }}
        </a>
        @endforeach
    </div>

    @endif
```
with:
```blade
    {{-- Popular industries --}}
    <h5 class="fw-semibold mb-3" id="industries">{{ __('companies.browse_industry') }}</h5>
    <div class="d-flex flex-wrap gap-2 mb-5">
        @foreach($industries->take(20) as $sni => $label)
        <a href="{{ route('companies.index', ['industry' => $sni]) }}"
           class="btn btn-sm rounded-pill"
           style="background:var(--brand-blue);color:#fff;border:none;">
            <i class="bi bi-briefcase me-1"></i>{{ $label }}
        </a>
        @endforeach
    </div>

    {{-- Bottom CTA banner --}}
    <div class="card border-0 shadow-sm mb-4" style="background:var(--brand-dark);">
        <div class="card-body p-4 d-flex justify-content-between align-items-center flex-wrap gap-3 text-white">
            <div>
                <div class="fw-bold fs-5">{{ __('companies.upsell_bottom_title') }}</div>
                <div class="text-white-50">{{ __('companies.upsell_bottom_desc') }}</div>
            </div>
            <a href="{{ route('pages.show', 'for-foretag') }}" class="btn btn-lg fw-semibold text-nowrap"
               style="background:var(--brand-yellow);color:#1a1a1a;">
                {{ __('companies.upsell_read_more') }}
            </a>
        </div>
    </div>

    @endif
```

- [ ] **Step 8: Run test to verify it passes**

Run: `php artisan test --filter=HomepageLandingContentTest`
Expected: PASS (6 tests).

- [ ] **Step 9: Run the full suite**

Run: `php artisan test`
Expected: all pass except the known pre-existing unrelated `ExampleTest` failure. `CompanySearchControllerTest` in particular must still pass — it exercises the same controller and view this task modified, and its `test_non_search_request_still_shows_landing_page` test now exercises the new landing content instead of the removed intent cards.

- [ ] **Step 10: Commit**

```bash
git add app/Http/Controllers/CompanyController.php resources/views/companies/index.blade.php \
        lang/sv/companies.php lang/en/companies.php tests/Feature/HomepageLandingContentTest.php
git commit -m "feat: redesign homepage with hero band, popular searches, premium spotlight, nearby-you"
```

**Note on browse-by-county/industry styling:** the mockup shows these as icon tiles grouped into broad categories (Bygg & Anläggning, Fordon & Transport, etc.). The real `$industries` data is raw SNI classification text (hundreds of fine-grained values, e.g. "Målning och tapetsering"), not pre-grouped into broad categories — there's no existing data model for that grouping. Rather than inventing a new category-mapping layer out of scope for this sub-project, these two blocks keep their existing pill-list presentation unchanged; only the `id="industries"` anchor is new.

---

### Task 7: Mobile-responsive QA pass

**Files:**
- Modify: `resources/views/companies/index.blade.php` (as needed, based on findings)
- Modify: `resources/views/companies/show.blade.php` (as needed, based on findings)
- Modify: `resources/views/layouts/app.blade.php` (as needed, based on findings)

This is a manual visual-QA task, not a TDD task — responsive layout can't be meaningfully asserted by PHPUnit. Everything built in Tasks 1-6 already uses Bootstrap 5's responsive grid classes (`col-6 col-md-3 col-lg-2`, `flex-wrap`, etc.), so this task is a verification-and-fix pass, not a rebuild. Use the `run` skill or `php artisan serve` + browser devtools.

- [ ] **Step 1: Start the app locally**

Run: `php artisan serve`

- [ ] **Step 2: Check the homepage at 375px width (iPhone SE) and 768px width (tablet)**

Visit `/foretag` (no query params) in browser devtools' responsive mode at both widths. Verify:
- The hero band headline/subtext wraps without overflowing horizontally.
- The search filters card (floating over the hero on desktop via `mt-n5`) does not overlap the hero text at narrow widths — if it does, add `mt-0` at the `@if(!$isSearching)` card class in `index.blade.php` inside a `@media (max-width: 767px)` block, or simplify to a plain Bootstrap breakpoint utility (e.g. change `mt-n5` to `mt-md-n5` so the negative margin only applies at `md` and up).
- The popular-searches and browse-by-industry grids drop to 2 columns (`col-6`) and don't overflow.
- The premium-spotlight and nearby-you cards stack to a single readable column.
- The bottom CTA banner's button doesn't get clipped — wraps below the text if needed (`flex-wrap` is already present; confirm visually).

- [ ] **Step 3: Check the free profile at 375px and 768px**

Visit any non-premium company's `/foretag/{slug}` page. Verify:
- The top/bottom upsell banners stack their text and button vertically on narrow widths (`flex-wrap` already present; confirm the button doesn't shrink unreadably — add `w-100` to the CTA button at the smallest breakpoint if it does, e.g. `class="btn btn-primary btn-sm text-nowrap w-100 w-sm-auto"`).
- The right-column sidebar (Kontaktuppgifter, Kategorier, map, share) stacks fully below the left column and each card's internal padding doesn't cause horizontal scroll.
- The similar-companies grid drops to 2 columns (`col-6`) at narrow widths.
- The map iframe (`ratio ratio-16x9`) scales down proportionally without overflowing its card.

- [ ] **Step 4: Check the navbar collapse**

At narrow widths, confirm the `navbar-toggler` button still opens the collapsed menu and all new links (Sök företag, Branscher, Om oss, För företag dropdown, Favoriter, Logga in, language switcher) are reachable and tappable without overlapping each other.

- [ ] **Step 5: Apply any fixes found, then re-check**

If Step 2-4 surfaced any overflow/overlap issues, fix them with the existing Bootstrap 5 utility classes already used throughout the app (`flex-wrap`, responsive `col-*` breakpoints, `text-truncate`, `w-100`) — no new CSS framework, no custom media-query stylesheet. Re-load the affected page at the same width to confirm the fix.

- [ ] **Step 6: Run the full test suite one final time**

Run: `php artisan test`
Expected: all pass except the known pre-existing unrelated `ExampleTest` failure — confirms none of the manual CSS-class tweaks broke any `assertSee`-based test from earlier tasks.

- [ ] **Step 7: Commit** (only if Step 5 required changes)

```bash
git add resources/views/companies/index.blade.php resources/views/companies/show.blade.php \
        resources/views/layouts/app.blade.php
git commit -m "fix: mobile-responsive polish on homepage, free profile, and navbar"
```
