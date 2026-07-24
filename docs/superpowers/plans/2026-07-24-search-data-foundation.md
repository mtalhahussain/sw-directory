# Search & Data Foundation Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Give companies real geo-coordinates and rebuild company search as a tiered, progressively-broadening query (exact → same industry+city → premium nationwide → nearby cities → same county) so searches almost never return just a handful of results, per `docs/superpowers/specs/2026-07-24-search-data-foundation-design.md`.

**Architecture:** A new `App\Services\CompanySearchService` owns the tiered query logic and is called from `CompanyController@index`, replacing the current single AND-query. Coordinates come from a new `postal_code_coordinates` lookup table (seeded once from a free public dataset) joined onto `companies.postal_code` via a one-time/rerunnable `companies:geocode` command — no per-row geocoding API calls, ever.

**Tech Stack:** Laravel 12, MySQL (production), PHPUnit 11 + SQLite in-memory (tests), Eloquent.

**Important environment finding (read before starting):** the test suite (`phpunit.xml`) runs on SQLite in-memory, but production runs MySQL. Two pre-existing issues currently make `RefreshDatabase` fail on **every** feature test in this repo, not just new ones — Task 1 and Task 2 fix these before any other work happens. Additionally, SQLite here has no `acos`/`radians` math functions, so the "nearby cities" distance tier uses a bounding-box SQL pre-filter (index-friendly, identical on both drivers) plus an exact Haversine distance check in PHP — no database-specific trig SQL anywhere.

---

### Task 1: Fix pre-existing migration bug blocking all `RefreshDatabase` tests

**Files:**
- Modify: `database/migrations/2026_03_15_000003_drop_unique_company_financials_company_id_period_start.php`

The migration calls `$table->dropForeign('company_financials_company_id_foreign')` (by constraint name) in both `up()` and `down()`. SQLite's grammar throws `RuntimeException: This database driver does not support dropping foreign keys by name.` Laravel resolves the identical constraint name from a column array on every driver, so switching to column-based dropping is a no-op behavior change on MySQL and makes it SQLite-safe.

- [ ] **Step 1: Make the fix**

In `up()`, change:
```php
$table->dropForeign('company_financials_company_id_foreign');
```
to:
```php
$table->dropForeign(['company_id']);
```

In `down()`, make the same change (the first `dropForeign` call in `down()`).

- [ ] **Step 2: Write a throwaway smoke test to confirm this specific error is gone**

Create `tests/Feature/_MigrationSmokeTest.php`:
```php
<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class _MigrationSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_migrations_run_on_sqlite(): void
    {
        $this->assertTrue(true);
    }
}
```

- [ ] **Step 3: Run it**

Run: `php artisan test --filter=_MigrationSmokeTest`
Expected: still FAILS, but now with a **different** error — `This database driver does not support fulltext index creation.` (that's Task 2's bug; confirms this task's fix worked and uncovered the next one).

- [ ] **Step 4: Commit**

```bash
git add database/migrations/2026_03_15_000003_drop_unique_company_financials_company_id_period_start.php
git commit -m "fix: drop company_financials FK by column instead of name for cross-driver support"
```

(Leave `tests/Feature/_MigrationSmokeTest.php` in place — Task 2 reuses it, then deletes it at the end.)

---

### Task 2: Make the FULLTEXT index migration driver-aware

**Files:**
- Modify: `database/migrations/2026_03_18_000001_add_search_indexes_to_companies_table.php`

SQLite cannot create FULLTEXT indexes at all. Production (MySQL) must keep the real FULLTEXT index unchanged; SQLite (tests) gets a plain index instead so migrations succeed — the plain index is never used for matching on SQLite because Task 9 also makes the query itself driver-aware.

- [ ] **Step 1: Make the fix**

Replace:
```php
$table->fullText('company_name', 'companies_company_name_fulltext');
```
with:
```php
if ($this->isMysql()) {
    $table->fullText('company_name', 'companies_company_name_fulltext');
} else {
    $table->index('company_name', 'companies_company_name_fulltext');
}
```

Replace the corresponding line in `down()`:
```php
$table->dropFullText('companies_company_name_fulltext');
```
with:
```php
if ($this->isMysql()) {
    $table->dropFullText('companies_company_name_fulltext');
} else {
    $table->dropIndex('companies_company_name_fulltext');
}
```

Add a private helper method to the anonymous migration class:
```php
private function isMysql(): bool
{
    return Schema::getConnection()->getDriverName() === 'mysql';
}
```

- [ ] **Step 2: Run the smoke test**

Run: `php artisan test --filter=_MigrationSmokeTest`
Expected: PASS.

- [ ] **Step 3: Delete the throwaway test and commit**

```bash
rm tests/Feature/_MigrationSmokeTest.php
git add database/migrations/2026_03_18_000001_add_search_indexes_to_companies_table.php
git commit -m "fix: make FULLTEXT index migration driver-aware so tests can run on SQLite"
```

---

### Task 3: Add `latitude`, `longitude`, `email` columns to `companies`

**Files:**
- Create: `database/migrations/2026_07_24_000001_add_geo_and_email_to_companies_table.php`
- Modify: `app/Models/Company.php`
- Test: `tests/Feature/CompanyGeoColumnsTest.php`

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/CompanyGeoColumnsTest.php`:
```php
<?php

namespace Tests\Feature;

use App\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyGeoColumnsTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_can_store_coordinates_and_email(): void
    {
        $company = Company::factory()->create([
            'latitude'  => 59.3293,
            'longitude' => 18.0686,
            'email'     => 'info@example.se',
        ]);

        $company->refresh();

        $this->assertEquals(59.3293, (float) $company->latitude);
        $this->assertEquals(18.0686, (float) $company->longitude);
        $this->assertEquals('info@example.se', $company->email);
    }

    public function test_geocoded_scope_only_returns_companies_with_coordinates(): void
    {
        Company::factory()->create(['latitude' => 59.3293, 'longitude' => 18.0686]);
        Company::factory()->create(['latitude' => null, 'longitude' => null]);

        $this->assertCount(1, Company::geocoded()->get());
    }
}
```

This test needs `Company::factory()`, which doesn't exist yet — Task 5 creates it. For now this test can't even run; that's expected, move to Step 2 which will also fail for the same reason until Task 5 lands. Skip running it here — write it now, it becomes green once Tasks 3+5 are both done. Continue to Step 2.

- [ ] **Step 2: Create the migration**

Create `database/migrations/2026_07_24_000001_add_geo_and_email_to_companies_table.php`:
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->decimal('latitude', 10, 7)->nullable()->after('address_geography');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            $table->string('email')->nullable()->after('website_url');

            $table->index(['latitude', 'longitude'], 'companies_lat_long_index');
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropIndex('companies_lat_long_index');
            $table->dropColumn(['latitude', 'longitude', 'email']);
        });
    }
};
```

- [ ] **Step 3: Update the Company model**

In `app/Models/Company.php`, add to `$fillable` (after `'website_url',`):
```php
        'email',
        'latitude',
        'longitude',
```

Add to `$casts`:
```php
        'latitude'          => 'decimal:7',
        'longitude'         => 'decimal:7',
```

Add a new scope method (near `scopeActive`):
```php
    public function scopeGeocoded($query)
    {
        return $query->whereNotNull('latitude')->whereNotNull('longitude');
    }
```

- [ ] **Step 4: Run migrations and confirm schema (manual check, factory comes next task)**

Run: `php artisan migrate:fresh --env=testing` is not applicable for SQLite `:memory:` — instead confirm via a quick throwaway RefreshDatabase test:

```bash
php artisan test --filter=CompanyGeoColumnsTest
```
Expected: FAIL with `Class "Database\Factories\CompanyFactory" not found` (confirms the migration itself is fine; factory is the only missing piece).

- [ ] **Step 5: Commit**

```bash
git add database/migrations/2026_07_24_000001_add_geo_and_email_to_companies_table.php app/Models/Company.php tests/Feature/CompanyGeoColumnsTest.php
git commit -m "feat: add latitude/longitude/email columns to companies"
```

---

### Task 4: `postal_code_coordinates` table and model

**Files:**
- Create: `database/migrations/2026_07_24_000002_create_postal_code_coordinates_table.php`
- Create: `app/Models/PostalCodeCoordinate.php`

- [ ] **Step 1: Create the migration**

Create `database/migrations/2026_07_24_000002_create_postal_code_coordinates_table.php`:
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('postal_code_coordinates', function (Blueprint $table) {
            $table->id();
            $table->string('postal_code', 15)->unique();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('postal_code_coordinates');
    }
};
```

- [ ] **Step 2: Create the model**

Create `app/Models/PostalCodeCoordinate.php`:
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PostalCodeCoordinate extends Model
{
    use HasFactory;

    protected $fillable = ['postal_code', 'latitude', 'longitude'];

    protected $casts = [
        'latitude'  => 'decimal:7',
        'longitude' => 'decimal:7',
    ];
}
```

- [ ] **Step 3: Commit**

```bash
git add database/migrations/2026_07_24_000002_create_postal_code_coordinates_table.php app/Models/PostalCodeCoordinate.php
git commit -m "feat: add postal_code_coordinates table and model"
```

---

### Task 5: `CompanyFactory`

**Files:**
- Create: `database/factories/CompanyFactory.php`

- [ ] **Step 1: Create the factory**

Create `database/factories/CompanyFactory.php`:
```php
<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Company>
 */
class CompanyFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->company();

        return [
            'slug'                    => Str::slug($name) . '-' . fake()->unique()->numerify('##########'),
            'company_name'            => $name,
            'organization_number'     => fake()->numerify('##########'),
            'status'                  => 'active',
            'city'                    => 'Västerås',
            'county'                  => 'Västmanlands län',
            'postal_code'             => '72212',
            'sni_code'                => '43341',
            'industry_classification' => 'Målare',
            'is_premium'              => false,
            'premium_badge'           => false,
            'is_highlighted'          => false,
            'priority_order'          => 0,
            'latitude'                => null,
            'longitude'               => null,
        ];
    }

    public function premium(): static
    {
        return $this->state(fn () => [
            'is_premium'    => true,
            'premium_badge' => true,
        ]);
    }

    public function inCity(string $city, string $county, ?float $lat = null, ?float $lng = null): static
    {
        return $this->state(fn () => [
            'city'      => $city,
            'county'    => $county,
            'latitude'  => $lat,
            'longitude' => $lng,
        ]);
    }
}
```

- [ ] **Step 2: Run the Task 3 test that was waiting on this factory**

Run: `php artisan test --filter=CompanyGeoColumnsTest`
Expected: PASS (2 tests).

- [ ] **Step 3: Commit**

```bash
git add database/factories/CompanyFactory.php
git commit -m "test: add CompanyFactory for feature tests"
```

---

### Task 6: `PostalCodeCoordinateFactory`

**Files:**
- Create: `database/factories/PostalCodeCoordinateFactory.php`

- [ ] **Step 1: Create the factory**

Create `database/factories/PostalCodeCoordinateFactory.php`:
```php
<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\PostalCodeCoordinate>
 */
class PostalCodeCoordinateFactory extends Factory
{
    public function definition(): array
    {
        return [
            'postal_code' => fake()->unique()->numerify('#####'),
            'latitude'    => fake()->latitude(55, 69),
            'longitude'   => fake()->longitude(11, 24),
        ];
    }
}
```

- [ ] **Step 2: Write and run a quick sanity test**

Create `tests/Unit/PostalCodeCoordinateFactoryTest.php`:
```php
<?php

namespace Tests\Unit;

use App\Models\PostalCodeCoordinate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PostalCodeCoordinateFactoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_factory_creates_a_valid_record(): void
    {
        $coord = PostalCodeCoordinate::factory()->create(['postal_code' => '72212']);

        $this->assertDatabaseHas('postal_code_coordinates', ['postal_code' => '72212']);
        $this->assertNotNull($coord->latitude);
    }
}
```

Run: `php artisan test --filter=PostalCodeCoordinateFactoryTest`
Expected: PASS.

- [ ] **Step 3: Commit**

```bash
git add database/factories/PostalCodeCoordinateFactory.php tests/Unit/PostalCodeCoordinateFactoryTest.php
git commit -m "test: add PostalCodeCoordinateFactory"
```

---

### Task 7: `postal-codes:import` command

**Files:**
- Create: `app/Console/Commands/ImportPostalCodeCoordinates.php`
- Test: `tests/Feature/ImportPostalCodeCoordinatesTest.php`

Parses a local GeoNames-format tab-separated file (`postal_code` is column index 1, `latitude` is column 9, `longitude` is column 10 — the standard `http://download.geonames.org/export/zip/SE.zip` → `SE.txt` layout) and upserts into `postal_code_coordinates`, averaging when a postal code appears on multiple lines.

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/ImportPostalCodeCoordinatesTest.php`:
```php
<?php

namespace Tests\Feature;

use App\Models\PostalCodeCoordinate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ImportPostalCodeCoordinatesTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_imports_and_averages_duplicate_postal_codes(): void
    {
        $path = sys_get_temp_dir() . '/se_postal_codes_test.txt';
        file_put_contents($path, implode("\n", [
            "SE\t72212\tVästerås\tVästmanland\t19\t\t\t\t\t59.6099\t16.5448\t4",
            "SE\t72212\tVästerås Centrum\tVästmanland\t19\t\t\t\t\t59.6101\t16.5450\t4",
            "SE\t11122\tStockholm\tStockholm\t01\t\t\t\t\t59.3293\t18.0686\t4",
        ]));

        $this->artisan('postal-codes:import', ['path' => $path])
            ->assertExitCode(0);

        $this->assertDatabaseCount('postal_code_coordinates', 2);

        $vasteras = PostalCodeCoordinate::where('postal_code', '72212')->first();
        $this->assertEqualsWithDelta(59.61, (float) $vasteras->latitude, 0.001);

        unlink($path);
    }

    public function test_it_fails_gracefully_for_missing_file(): void
    {
        $this->artisan('postal-codes:import', ['path' => '/nonexistent/path.txt'])
            ->assertExitCode(1);
    }
}
```

- [ ] **Step 2: Run it to verify it fails**

Run: `php artisan test --filter=ImportPostalCodeCoordinatesTest`
Expected: FAIL — command `postal-codes:import` does not exist.

- [ ] **Step 3: Implement the command**

Create `app/Console/Commands/ImportPostalCodeCoordinates.php`:
```php
<?php

namespace App\Console\Commands;

use App\Models\PostalCodeCoordinate;
use Illuminate\Console\Command;

class ImportPostalCodeCoordinates extends Command
{
    protected $signature = 'postal-codes:import {path : Path to a GeoNames-format SE.txt tab-separated file}';

    protected $description = 'Import Swedish postal code centroid coordinates from a GeoNames-format file';

    public function handle(): int
    {
        $path = $this->argument('path');

        if (! file_exists($path)) {
            $this->error("File not found: {$path}");
            return self::FAILURE;
        }

        $grouped = [];
        $handle  = fopen($path, 'r');

        while (($line = fgets($handle)) !== false) {
            $cols = explode("\t", rtrim($line, "\n"));
            if (count($cols) < 11) {
                continue;
            }

            $postalCode = preg_replace('/\D/', '', $cols[1]);
            $lat        = (float) $cols[9];
            $lng        = (float) $cols[10];

            if ($postalCode === '' || $lat === 0.0 || $lng === 0.0) {
                continue;
            }

            $grouped[$postalCode]['lat'][] = $lat;
            $grouped[$postalCode]['lng'][] = $lng;
        }
        fclose($handle);

        $now  = now();
        $rows = [];

        foreach ($grouped as $postalCode => $coords) {
            $rows[] = [
                'postal_code' => $postalCode,
                'latitude'    => array_sum($coords['lat']) / count($coords['lat']),
                'longitude'   => array_sum($coords['lng']) / count($coords['lng']),
                'created_at'  => $now,
                'updated_at'  => $now,
            ];
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            PostalCodeCoordinate::upsert($chunk, ['postal_code'], ['latitude', 'longitude', 'updated_at']);
        }

        $this->info('Imported ' . count($rows) . ' postal code coordinates.');

        return self::SUCCESS;
    }
}
```

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --filter=ImportPostalCodeCoordinatesTest`
Expected: PASS (2 tests).

- [ ] **Step 5: Commit**

```bash
git add app/Console/Commands/ImportPostalCodeCoordinates.php tests/Feature/ImportPostalCodeCoordinatesTest.php
git commit -m "feat: add postal-codes:import command"
```

- [ ] **Step 6 (manual, production/staging only — not part of automated tests):** Download the real dataset and run the import once:

```bash
curl -o /tmp/SE.zip http://download.geonames.org/export/zip/SE.zip
unzip /tmp/SE.zip -d /tmp/se_postal
php artisan postal-codes:import /tmp/se_postal/SE.txt
```

This dataset is public domain / CC-BY per GeoNames.org's license. Note the result count it prints — expect on the order of 10,000+ rows for Sweden.

---

### Task 8: `companies:geocode` backfill command

**Files:**
- Create: `app/Console/Commands/GeocodeCompanies.php`
- Modify: `routes/console.php`
- Test: `tests/Feature/GeocodeCompaniesTest.php`

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/GeocodeCompaniesTest.php`:
```php
<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\PostalCodeCoordinate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GeocodeCompaniesTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_backfills_coordinates_from_matching_postal_code(): void
    {
        PostalCodeCoordinate::factory()->create([
            'postal_code' => '72212',
            'latitude'    => 59.6099,
            'longitude'   => 16.5448,
        ]);

        $company = Company::factory()->create([
            'postal_code' => '722 12',
            'latitude'    => null,
            'longitude'   => null,
        ]);

        $this->artisan('companies:geocode')->assertExitCode(0);

        $company->refresh();
        $this->assertEqualsWithDelta(59.6099, (float) $company->latitude, 0.0001);
        $this->assertEqualsWithDelta(16.5448, (float) $company->longitude, 0.0001);
    }

    public function test_it_skips_companies_with_no_matching_postal_code(): void
    {
        $company = Company::factory()->create([
            'postal_code' => '99999',
            'latitude'    => null,
            'longitude'   => null,
        ]);

        $this->artisan('companies:geocode')->assertExitCode(0);

        $company->refresh();
        $this->assertNull($company->latitude);
    }

    public function test_it_does_not_touch_already_geocoded_companies(): void
    {
        PostalCodeCoordinate::factory()->create([
            'postal_code' => '72212',
            'latitude'    => 59.6099,
            'longitude'   => 16.5448,
        ]);

        $company = Company::factory()->create([
            'postal_code' => '72212',
            'latitude'    => 1.111111,
            'longitude'   => 2.222222,
        ]);

        $this->artisan('companies:geocode')->assertExitCode(0);

        $company->refresh();
        $this->assertEqualsWithDelta(1.111111, (float) $company->latitude, 0.0001);
    }
}
```

- [ ] **Step 2: Run it to verify it fails**

Run: `php artisan test --filter=GeocodeCompaniesTest`
Expected: FAIL — command `companies:geocode` does not exist.

- [ ] **Step 3: Implement the command**

Create `app/Console/Commands/GeocodeCompanies.php`:
```php
<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Models\PostalCodeCoordinate;
use Illuminate\Console\Command;

class GeocodeCompanies extends Command
{
    protected $signature = 'companies:geocode';

    protected $description = 'Backfill latitude/longitude for companies missing coordinates, using their postal code';

    public function handle(): int
    {
        $count = 0;

        Company::whereNull('latitude')
            ->whereNotNull('postal_code')
            ->chunkById(500, function ($companies) use (&$count) {
                foreach ($companies as $company) {
                    $normalized = preg_replace('/\D/', '', (string) $company->postal_code);

                    $coordinate = PostalCodeCoordinate::where('postal_code', $normalized)->first();

                    if (! $coordinate) {
                        continue;
                    }

                    $company->update([
                        'latitude'  => $coordinate->latitude,
                        'longitude' => $coordinate->longitude,
                    ]);

                    $count++;
                }
            });

        $this->info("Geocoded {$count} companies.");

        return self::SUCCESS;
    }
}
```

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --filter=GeocodeCompaniesTest`
Expected: PASS (3 tests).

- [ ] **Step 5: Schedule it to run daily so new imports get geocoded automatically**

In `routes/console.php`, add below the existing `import:process` schedule:
```php
Schedule::command('companies:geocode')->daily();
```

- [ ] **Step 6: Commit**

```bash
git add app/Console/Commands/GeocodeCompanies.php routes/console.php tests/Feature/GeocodeCompaniesTest.php
git commit -m "feat: add companies:geocode backfill command, scheduled daily"
```

---

### Task 9: `CompanySearchService` — Tier 1 (exact match, driver-aware)

**Files:**
- Create: `app/Services/CompanySearchService.php`
- Test: `tests/Feature/CompanySearchServiceTest.php`

This extracts the current `CompanyController@index` matching logic unchanged in behavior, except the FULLTEXT branch only runs on MySQL — SQLite (and any short-word case, as today) uses `LIKE`. This is the foundation the later tiers build on inside the same file/test class.

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/CompanySearchServiceTest.php`:
```php
<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Services\CompanySearchService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanySearchServiceTest extends TestCase
{
    use RefreshDatabase;

    private CompanySearchService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new CompanySearchService();
    }

    public function test_exact_tier_matches_by_name_city_and_industry(): void
    {
        $match = Company::factory()->create([
            'company_name' => 'Anders Måleri AB',
            'city'         => 'Västerås',
            'sni_code'     => '43341',
        ]);

        Company::factory()->create([
            'company_name' => 'Anders Måleri AB',
            'city'         => 'Uppsala',
            'sni_code'     => '43341',
        ]);

        $result = $this->service->search('Anders Måleri', 'Västerås', '43341');

        $this->assertCount(1, $result['tiers'][0]['companies']);
        $this->assertEquals($match->id, $result['tiers'][0]['companies']->first()->id);
        $this->assertEquals('exact', $result['tiers'][0]['key']);
    }

    public function test_org_number_search_still_works(): void
    {
        $company = Company::factory()->create(['organization_number' => '5567891234']);

        $result = $this->service->search('5567891234', null, null);

        $this->assertCount(1, $result['tiers'][0]['companies']);
        $this->assertEquals($company->id, $result['tiers'][0]['companies']->first()->id);
    }

    public function test_short_word_names_fall_back_to_like_match(): void
    {
        $company = Company::factory()->create(['company_name' => 'S.B Kungsbacka AB']);

        $result = $this->service->search('S.B Kungsbacka', null, null);

        $this->assertCount(1, $result['tiers'][0]['companies']);
        $this->assertEquals($company->id, $result['tiers'][0]['companies']->first()->id);
    }
}
```

- [ ] **Step 2: Run it to verify it fails**

Run: `php artisan test --filter=CompanySearchServiceTest`
Expected: FAIL — class `App\Services\CompanySearchService` does not exist.

- [ ] **Step 3: Implement Tier 1**

Create `app/Services/CompanySearchService.php`:
```php
<?php

namespace App\Services;

use App\Models\Company;
use Illuminate\Database\Eloquent\Builder;

class CompanySearchService
{
    private const BROADEN_THRESHOLD = 10;

    public function search(string $term = '', ?string $city = null, ?string $sniCode = null, int $page = 1): array
    {
        $term = trim($term);
        $seenIds = [];
        $tiers   = [];

        $exact = $this->baseQuery($term, $city, $sniCode)
            ->prioritised()
            ->paginate(20, ['*'], 'page', $page);

        $this->markSeen($seenIds, $exact->items());

        $tiers[] = [
            'key'       => 'exact',
            'title'     => $this->exactTitle($sniCode, $city),
            'companies' => $exact,
        ];

        return ['tiers' => $tiers];
    }

    private function baseQuery(string $term, ?string $city, ?string $sniCode): Builder
    {
        $query = Company::active();

        if ($term !== '') {
            $query->where(function (Builder $q) use ($term) {
                if (preg_match('/^[\d\s\-]{5,15}$/', $term)) {
                    $plain = preg_replace('/[\s\-]/', '', $term);
                    $q->where('organization_number', 'like', $term . '%')
                      ->orWhere('organization_number', 'like', $plain . '%');
                } else {
                    $this->applyNameMatch($q, $term);
                }
            });
        }

        if ($city) {
            $query->where('city', $city);
        }

        if ($sniCode) {
            $query->where('sni_code', $sniCode);
        }

        return $query;
    }

    private function applyNameMatch(Builder $query, string $term): void
    {
        $words        = preg_split('/\s+/', $term);
        $hasShortWord = collect($words)->contains(fn ($w) => mb_strlen($w) <= 2);
        $isMysql      = $query->getConnection()->getDriverName() === 'mysql';

        if (! $isMysql || $hasShortWord) {
            $query->where('company_name', 'like', '%' . $term . '%');
            return;
        }

        $safeTerm = implode(' ', array_map(
            fn ($w) => '+' . preg_replace('/[+\-><()*~"@]+/', '', $w) . '*',
            array_filter($words)
        ));

        $query->whereRaw('MATCH(company_name) AGAINST(? IN BOOLEAN MODE)', [$safeTerm]);
    }

    private function markSeen(array &$seenIds, iterable $companies): void
    {
        foreach ($companies as $company) {
            $seenIds[$company->id] = true;
        }
    }

    private function exactTitle(?string $sniCode, ?string $city): string
    {
        return $city ? "Sökresultat i {$city}" : 'Sökresultat';
    }
}
```

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --filter=CompanySearchServiceTest`
Expected: PASS (3 tests).

- [ ] **Step 5: Commit**

```bash
git add app/Services/CompanySearchService.php tests/Feature/CompanySearchServiceTest.php
git commit -m "feat: add CompanySearchService with tier-1 exact match (driver-aware)"
```

---

### Task 10: Tier 2 — same industry + city

**Files:**
- Modify: `app/Services/CompanySearchService.php`
- Modify: `tests/Feature/CompanySearchServiceTest.php`

- [ ] **Step 1: Add the failing test**

Add to `CompanySearchServiceTest`:
```php
    public function test_broadens_to_same_industry_and_city_when_exact_tier_is_thin(): void
    {
        Company::factory()->create([
            'company_name' => 'Anders Måleri AB',
            'city'         => 'Västerås',
            'sni_code'     => '43341',
        ]);

        $sameCityDifferentName = Company::factory()->create([
            'company_name' => 'Västerås Måleri & Tapetsering AB',
            'city'         => 'Västerås',
            'sni_code'     => '43341',
        ]);

        $result = $this->service->search('Anders Måleri', 'Västerås', '43341');

        $keys = array_column($result['tiers'], 'key');
        $this->assertContains('same_city', $keys);

        $sameCityTier = collect($result['tiers'])->firstWhere('key', 'same_city');
        $this->assertTrue($sameCityTier['companies']->contains('id', $sameCityDifferentName->id));
    }

    public function test_does_not_broaden_when_exact_tier_already_meets_threshold(): void
    {
        Company::factory()->count(10)->create([
            'company_name' => 'Anders Måleri AB',
            'city'         => 'Västerås',
            'sni_code'     => '43341',
        ]);

        $result = $this->service->search('Anders Måleri', 'Västerås', '43341');

        $keys = array_column($result['tiers'], 'key');
        $this->assertNotContains('same_city', $keys);
    }
```

- [ ] **Step 2: Run to verify it fails**

Run: `php artisan test --filter=CompanySearchServiceTest`
Expected: FAIL — `same_city` tier never appears.

- [ ] **Step 3: Implement Tier 2**

In `app/Services/CompanySearchService.php`, add the constant:
```php
    private const TIER_LIMIT = 12;
```

Replace the `search()` method body:
```php
    public function search(string $term = '', ?string $city = null, ?string $sniCode = null, int $page = 1): array
    {
        $term    = trim($term);
        $seenIds = [];
        $tiers   = [];

        $exact = $this->baseQuery($term, $city, $sniCode)
            ->prioritised()
            ->paginate(20, ['*'], 'page', $page);

        $this->markSeen($seenIds, $exact->items());

        $tiers[] = [
            'key'       => 'exact',
            'title'     => $this->exactTitle($sniCode, $city),
            'companies' => $exact,
        ];

        if ($this->hasEnough($seenIds) || ! $sniCode) {
            return ['tiers' => $tiers];
        }

        if ($city) {
            $sameCity = Company::active()
                ->where('sni_code', $sniCode)
                ->where('city', $city)
                ->whereNotIn('id', array_keys($seenIds))
                ->prioritised()
                ->limit(self::TIER_LIMIT)
                ->get();

            if ($sameCity->isNotEmpty()) {
                $this->markSeen($seenIds, $sameCity);
                $tiers[] = [
                    'key'       => 'same_city',
                    'title'     => "Fler företag i {$city}",
                    'companies' => $sameCity,
                ];
            }
        }

        return ['tiers' => $tiers];
    }

    private function hasEnough(array $seenIds): bool
    {
        return count($seenIds) >= self::BROADEN_THRESHOLD;
    }
```

Note: this condition (`! $sniCode`, with `$city` checked separately just for the Tier 2 block) already makes `test_search_without_city_skips_same_city_and_nearby_tiers` (added in Task 14) pass — no city means the Tier 2 block is simply skipped while later tiers still get a chance to run.

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --filter=CompanySearchServiceTest`
Expected: PASS (5 tests).

- [ ] **Step 5: Commit**

```bash
git add app/Services/CompanySearchService.php tests/Feature/CompanySearchServiceTest.php
git commit -m "feat: add tier-2 same-industry-and-city broadening"
```

---

### Task 11: Tier 3 — premium nationwide

**Files:**
- Modify: `app/Services/CompanySearchService.php`
- Modify: `tests/Feature/CompanySearchServiceTest.php`

- [ ] **Step 1: Add the failing test**

```php
    public function test_broadens_to_premium_companies_nationwide(): void
    {
        Company::factory()->create([
            'company_name' => 'Anders Måleri AB',
            'city'         => 'Västerås',
            'sni_code'     => '43341',
        ]);

        $premiumElsewhere = Company::factory()->premium()->create([
            'company_name' => 'Rikstäckande Måleri AB',
            'city'         => 'Malmö',
            'sni_code'     => '43341',
        ]);

        $result = $this->service->search('Anders Måleri', 'Västerås', '43341');

        $premiumTier = collect($result['tiers'])->firstWhere('key', 'premium');
        $this->assertNotNull($premiumTier);
        $this->assertTrue($premiumTier['companies']->contains('id', $premiumElsewhere->id));
    }
```

- [ ] **Step 2: Run to verify it fails**

Run: `php artisan test --filter=CompanySearchServiceTest`
Expected: FAIL — no `premium` tier present.

- [ ] **Step 3: Implement Tier 3**

In `search()`, immediately after the Tier 2 block (the `if ($city) { ... }` block from Task 10) and before the final `return ['tiers' => $tiers];`, insert:
```php
        if ($this->hasEnough($seenIds) || ! $sniCode) {
            return ['tiers' => $tiers];
        }

        $premium = Company::active()
            ->where('sni_code', $sniCode)
            ->where('is_premium', true)
            ->whereNotIn('id', array_keys($seenIds))
            ->prioritised()
            ->limit(self::TIER_LIMIT)
            ->get();

        if ($premium->isNotEmpty()) {
            $this->markSeen($seenIds, $premium);
            $tiers[] = [
                'key'       => 'premium',
                'title'     => 'Premium-företag',
                'companies' => $premium,
            ];
        }
```

The Tier 2 block's own condition from Task 10 is unchanged by this task.

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --filter=CompanySearchServiceTest`
Expected: PASS (6 tests).

- [ ] **Step 5: Commit**

```bash
git add app/Services/CompanySearchService.php tests/Feature/CompanySearchServiceTest.php
git commit -m "feat: add tier-3 premium-nationwide broadening"
```

---

### Task 12: Tier 4 — nearby cities (bounding box + Haversine)

**Files:**
- Modify: `app/Services/CompanySearchService.php`
- Modify: `tests/Feature/CompanySearchServiceTest.php`

The searched city's centroid is derived by averaging the lat/long of geocoded companies already in that city — no separate city/coordinate table needed.

- [ ] **Step 1: Add the failing test**

```php
    public function test_broadens_to_nearby_cities_within_25km(): void
    {
        // Västerås centroid ~ (59.6099, 16.5448)
        Company::factory()->create([
            'company_name' => 'Anders Måleri AB',
            'city'         => 'Västerås',
            'sni_code'     => '43341',
            'latitude'     => 59.6099,
            'longitude'    => 16.5448,
        ]);

        // Hallstahammar is ~15km from Västerås — should appear
        $nearby = Company::factory()->create([
            'company_name' => 'Hallsta Måleri AB',
            'city'         => 'Hallstahammar',
            'sni_code'     => '43341',
            'latitude'     => 59.6167,
            'longitude'    => 16.2167,
        ]);

        // Stockholm is ~100km from Västerås — should NOT appear
        $farAway = Company::factory()->create([
            'company_name' => 'Stockholms Måleri AB',
            'city'         => 'Stockholm',
            'sni_code'     => '43341',
            'latitude'     => 59.3293,
            'longitude'    => 18.0686,
        ]);

        $result = $this->service->search('Anders Måleri', 'Västerås', '43341');

        $nearbyTier = collect($result['tiers'])->firstWhere('key', 'nearby');
        $this->assertNotNull($nearbyTier);
        $this->assertTrue($nearbyTier['companies']->contains('id', $nearby->id));
        $this->assertFalse($nearbyTier['companies']->contains('id', $farAway->id));
    }
```

- [ ] **Step 2: Run to verify it fails**

Run: `php artisan test --filter=CompanySearchServiceTest`
Expected: FAIL — no `nearby` tier present.

- [ ] **Step 3: Implement Tier 4**

Add constants:
```php
    private const NEARBY_RADIUS_KM = 25;
```

After the Tier 3 block, before the final `return ['tiers' => $tiers];`, insert:
```php
        if ($this->hasEnough($seenIds) || ! $sniCode || ! $city) {
            return ['tiers' => $tiers];
        }

        $centroid = $this->cityCentroid($city);

        if ($centroid) {
            [$latMin, $latMax, $lngMin, $lngMax] = $this->boundingBox(
                $centroid['lat'],
                $centroid['lng'],
                self::NEARBY_RADIUS_KM
            );

            $nearby = Company::active()
                ->where('sni_code', $sniCode)
                ->where('city', '!=', $city)
                ->whereNotIn('id', array_keys($seenIds))
                ->whereBetween('latitude', [$latMin, $latMax])
                ->whereBetween('longitude', [$lngMin, $lngMax])
                ->prioritised()
                ->get()
                ->filter(fn ($c) => $this->distanceKm(
                    $centroid['lat'],
                    $centroid['lng'],
                    (float) $c->latitude,
                    (float) $c->longitude
                ) <= self::NEARBY_RADIUS_KM)
                ->take(self::TIER_LIMIT)
                ->values();

            if ($nearby->isNotEmpty()) {
                $this->markSeen($seenIds, $nearby);
                $tiers[] = [
                    'key'       => 'nearby',
                    'title'     => 'Företag i närheten',
                    'companies' => $nearby,
                ];
            }
        }
```

Add the three private helper methods:
```php
    private function cityCentroid(string $city): ?array
    {
        $row = Company::where('city', $city)->geocoded()
            ->selectRaw('AVG(latitude) as lat, AVG(longitude) as lng')
            ->first();

        if (! $row || $row->lat === null) {
            return null;
        }

        return ['lat' => (float) $row->lat, 'lng' => (float) $row->lng];
    }

    private function boundingBox(float $lat, float $lng, float $radiusKm): array
    {
        $latDelta = $radiusKm / 111.0;
        $lngDelta = $radiusKm / (111.0 * max(cos(deg2rad($lat)), 0.000001));

        return [$lat - $latDelta, $lat + $latDelta, $lng - $lngDelta, $lng + $lngDelta];
    }

    private function distanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $earthRadiusKm = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return $earthRadiusKm * (2 * atan2(sqrt($a), sqrt(1 - $a)));
    }
```

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --filter=CompanySearchServiceTest`
Expected: PASS (7 tests).

- [ ] **Step 5: Commit**

```bash
git add app/Services/CompanySearchService.php tests/Feature/CompanySearchServiceTest.php
git commit -m "feat: add tier-4 nearby-cities broadening (bounding box + Haversine)"
```

---

### Task 13: Tier 5 — same county (final broaden)

**Files:**
- Modify: `app/Services/CompanySearchService.php`
- Modify: `tests/Feature/CompanySearchServiceTest.php`

- [ ] **Step 1: Add the failing test**

```php
    public function test_broadens_to_same_county_as_last_resort(): void
    {
        Company::factory()->create([
            'company_name' => 'Anders Måleri AB',
            'city'         => 'Västerås',
            'county'       => 'Västmanlands län',
            'sni_code'     => '43341',
        ]);

        $sameCounty = Company::factory()->create([
            'company_name' => 'Sala Måleri AB',
            'city'         => 'Sala',
            'county'       => 'Västmanlands län',
            'sni_code'     => '43341',
        ]);

        $result = $this->service->search('Anders Måleri', 'Västerås', '43341');

        $countyTier = collect($result['tiers'])->firstWhere('key', 'county');
        $this->assertNotNull($countyTier);
        $this->assertTrue($countyTier['companies']->contains('id', $sameCounty->id));
    }
```

- [ ] **Step 2: Run to verify it fails**

Run: `php artisan test --filter=CompanySearchServiceTest`
Expected: FAIL — no `county` tier present.

- [ ] **Step 3: Implement Tier 5**

After the Tier 4 block, before the final `return ['tiers' => $tiers];`, insert:
```php
        if ($this->hasEnough($seenIds) || ! $sniCode || ! $city) {
            return ['tiers' => $tiers];
        }

        $county = Company::where('city', $city)->whereNotNull('county')->value('county');

        if ($county) {
            $broader = Company::active()
                ->where('sni_code', $sniCode)
                ->where('county', $county)
                ->whereNotIn('id', array_keys($seenIds))
                ->prioritised()
                ->limit(self::TIER_LIMIT)
                ->get();

            if ($broader->isNotEmpty()) {
                $this->markSeen($seenIds, $broader);
                $tiers[] = [
                    'key'       => 'county',
                    'title'     => "Företag i {$county}",
                    'companies' => $broader,
                ];
            }
        }
```

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --filter=CompanySearchServiceTest`
Expected: PASS (8 tests).

- [ ] **Step 5: Commit**

```bash
git add app/Services/CompanySearchService.php tests/Feature/CompanySearchServiceTest.php
git commit -m "feat: add tier-5 same-county broadening"
```

---

### Task 14: Edge cases

**Files:**
- Modify: `tests/Feature/CompanySearchServiceTest.php`

These exercise behavior already implemented by Tasks 9–13 — no service code should need to change if the earlier tasks were implemented as specified. If any of these fail, fix `CompanySearchService` to satisfy them (do not weaken the test).

- [ ] **Step 1: Add the tests**

```php
    public function test_plain_name_search_without_industry_skips_all_broadening_tiers(): void
    {
        Company::factory()->create(['company_name' => 'Unikt Företagsnamn AB']);

        $result = $this->service->search('Unikt Företagsnamn', null, null);

        $this->assertCount(1, $result['tiers']);
        $this->assertEquals('exact', $result['tiers'][0]['key']);
    }

    public function test_search_without_city_skips_same_city_and_nearby_tiers(): void
    {
        Company::factory()->create([
            'company_name' => 'Anders Måleri AB',
            'sni_code'     => '43341',
        ]);

        $result = $this->service->search('Anders Måleri', null, '43341');

        $keys = array_column($result['tiers'], 'key');
        $this->assertNotContains('same_city', $keys);
        $this->assertNotContains('nearby', $keys);
    }

    public function test_ungeocoded_company_is_excluded_from_nearby_tier_without_error(): void
    {
        Company::factory()->create([
            'company_name' => 'Anders Måleri AB',
            'city'         => 'Västerås',
            'sni_code'     => '43341',
            'latitude'     => 59.6099,
            'longitude'    => 16.5448,
        ]);

        // Same industry, different city, but never geocoded
        Company::factory()->create([
            'company_name' => 'Okänd Placering Måleri AB',
            'city'         => 'Enköping',
            'sni_code'     => '43341',
            'latitude'     => null,
            'longitude'    => null,
        ]);

        $result = $this->service->search('Anders Måleri', 'Västerås', '43341');

        // Should not throw, and the ungeocoded company should not appear in "nearby"
        $nearbyTier = collect($result['tiers'])->firstWhere('key', 'nearby');
        if ($nearbyTier) {
            $this->assertFalse($nearbyTier['companies']->contains('company_name', 'Okänd Placering Måleri AB'));
        } else {
            $this->assertTrue(true); // no nearby tier at all is also correct here
        }
    }

    public function test_searched_city_with_no_geocoded_companies_skips_nearby_tier(): void
    {
        Company::factory()->create([
            'company_name' => 'Anders Måleri AB',
            'city'         => 'Västerås',
            'sni_code'     => '43341',
            'latitude'     => null,
            'longitude'    => null,
        ]);

        $result = $this->service->search('Anders Måleri', 'Västerås', '43341');

        $keys = array_column($result['tiers'], 'key');
        $this->assertNotContains('nearby', $keys);
    }
```

- [ ] **Step 2: Run all edge-case tests**

Run: `php artisan test --filter=CompanySearchServiceTest`
Expected: PASS (12 tests total). If any fail, fix the implementation in `CompanySearchService` (the design already accounts for each case — a failure here means an implementation slip in an earlier task, not a new requirement).

- [ ] **Step 3: Commit**

```bash
git add tests/Feature/CompanySearchServiceTest.php
git commit -m "test: add edge-case coverage for CompanySearchService"
```

---

### Task 15: Wire `CompanyController@index` to `CompanySearchService`

**Files:**
- Modify: `app/Http/Controllers/CompanyController.php`
- Modify: `resources/views/companies/index.blade.php`
- Test: `tests/Feature/CompanySearchControllerTest.php`

The homepage/search-results visual redesign is a separate sub-project (Homepage + Free Profile + Mobile). This task only makes the existing view render the new tiered data shape without breaking — functional, not a redesign.

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/CompanySearchControllerTest.php`:
```php
<?php

namespace Tests\Feature;

use App\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanySearchControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_page_renders_tiered_results(): void
    {
        Company::factory()->create([
            'company_name' => 'Anders Måleri AB',
            'city'         => 'Västerås',
            'sni_code'     => '43341',
        ]);

        $response = $this->get('/foretag?q=Anders+Måleri&city=Västerås&industry=43341');

        $response->assertOk();
        $response->assertSee('Anders Måleri AB');
    }

    public function test_non_search_request_still_shows_landing_page(): void
    {
        $response = $this->get('/foretag');

        $response->assertOk();
    }
}
```

- [ ] **Step 2: Run it to verify it fails**

Run: `php artisan test --filter=CompanySearchControllerTest`
Expected: FAIL (view doesn't know about a `city` param / tiered data yet — or passes coincidentally; either way, proceed to wire it properly).

- [ ] **Step 3: Update the controller**

Replace the body of `CompanyController::index()` in `app/Http/Controllers/CompanyController.php`:
```php
    public function index(Request $request, \App\Services\CompanySearchService $searchService)
    {
        $search   = trim($request->input('q', ''));
        $county   = $request->input('county');
        $industry = $request->input('industry');
        $city     = $request->input('city');

        $isSearching = $search !== '' || $county !== null || $industry !== null || $city !== null;

        $counties = Cache::remember('companies:counties', 3600, fn() =>
            Company::active()->distinct()->orderBy('county')->pluck('county')->filter()->values()
        );

        $industries = Cache::remember('companies:industries', 3600, fn() =>
            Company::active()->distinct()->orderBy('industry_classification')
                   ->pluck('industry_classification', 'sni_code')->filter()
        );

        $tiers = null;

        if ($isSearching) {
            if ($county && ! $city && ! $industry) {
                // Direct county-browse links (existing homepage behavior) stay a simple exact filter —
                // the progressive tiers apply to the smart search flow (name/city/industry combos).
                $companies = Company::active()->where('county', $county)->prioritised()->paginate(20)->withQueryString();
                $tiers = [['key' => 'exact', 'title' => "Företag i {$county}", 'companies' => $companies]];
            } else {
                $result = $searchService->search($search, $city, $industry, (int) $request->input('page', 1));
                $tiers  = $result['tiers'];
            }
        }

        return view('companies.index', compact('tiers', 'counties', 'industries', 'isSearching'));
    }
```

Remove the now-unused `Cache` import line only if it becomes unused — it is still used above, so leave the `use Illuminate\Support\Facades\Cache;` import as-is.

- [ ] **Step 4: Update the view**

Open `resources/views/companies/index.blade.php` and find the `@if($isSearching)` branch that currently loops over `$companies` (a flat paginator) to render cards. Replace that loop with a loop over `$tiers`, keeping the existing card markup/partial for each company but wrapping each tier in a labeled section:

```blade
@foreach($tiers as $tier)
    <div class="mb-4">
        <h5 class="mb-3">{{ $tier['title'] }}</h5>
        <div class="row">
            @foreach($tier['companies'] as $company)
                {{-- existing single-company card markup/include goes here, unchanged --}}
            @endforeach
        </div>
    </div>
@endforeach

@if($tiers && $tiers[0]['companies'] instanceof \Illuminate\Contracts\Pagination\Paginator)
    {{ $tiers[0]['companies']->links() }}
@endif
```

Keep whatever the existing per-company card partial/include is (do not redesign it — that belongs to the Homepage sub-project). This step's only job is to stop the view from breaking now that the controller passes `$tiers` instead of `$companies`.

- [ ] **Step 5: Run tests to verify they pass**

Run: `php artisan test --filter=CompanySearchControllerTest`
Expected: PASS (2 tests).

Run the full suite to make sure nothing else broke:
Run: `php artisan test`
Expected: all tests PASS.

- [ ] **Step 6: Commit**

```bash
git add app/Http/Controllers/CompanyController.php resources/views/companies/index.blade.php tests/Feature/CompanySearchControllerTest.php
git commit -m "feat: wire CompanyController to CompanySearchService, render tiered results"
```

---

### Task 16: Final verification

- [ ] **Step 1: Run the entire automated suite**

Run: `php artisan test`
Expected: all tests pass (no regressions in existing `Admin\CompanyController`, `Page`, `Profile` tests, etc.).

- [ ] **Step 2: Manual MySQL verification (cannot be automated — SQLite tests don't exercise the real FULLTEXT path)**

Against a real MySQL database with migrations run and at least a few real companies:
```bash
php artisan tinker
>>> app(App\Services\CompanySearchService::class)->search('Målare', 'Västerås', null)
```
Confirm the `exact` tier uses the FULLTEXT branch (check the query log via `DB::listen` or `DB::getQueryLog()`) and returns sensible results — this is the one code path Task 9's driver check means SQLite tests never actually exercise.

- [ ] **Step 3: Note remaining follow-up (out of scope for this plan)**

Running `postal-codes:import` and `companies:geocode` against the real production dataset (Task 7 Step 6 and Task 8) is an operational step for whoever deploys this — it requires internet access and the real company dataset, neither available in an automated test run. Confirm it's been done before the Premium Profile and Homepage sub-projects rely on `nearby`/distance features being populated with real data.
