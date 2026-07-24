# Admin Panel Additions Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Add six new company-related content types (opening hours, socials, FAQ, certifications, services, reviews) with admin CRUD and a public, moderated review-submission form, per `docs/superpowers/specs/2026-07-24-admin-panel-additions-design.md`.

**Architecture:** Six new tables/models, each `belongsTo(Company::class)`. Variable-length lists (FAQ, certifications, services) follow the existing `CompanyFinancialController` nested-resource pattern exactly (create/store/edit/update/destroy, redirect to `admin.companies.show`). Fixed-length lists (opening hours: 7 days, socials: 4 platforms) get a single edit/update pair that upserts all rows at once. Reviews get a top-level admin moderation queue plus a public submission endpoint.

**Tech Stack:** Laravel 12, Bootstrap 5 admin panel (existing convention), PHPUnit + SQLite (tests), bilingual `lang/en/admin.php` + `lang/sv/admin.php`.

**Correction vs. the design spec:** the spec's "Public Review Submission" section assumed an existing "Skriv ett omdöme" button being replaced on the public show page. On inspection, no such button exists anywhere in the current `resources/views/companies/show.blade.php` — there is no review section at all today (confirmed: zero references to reviews/ratings in that file). Task 10 below adds a brand-new review section, not a replacement.

---

### Task 1: Migrations for all six new tables

**Files:**
- Create: `database/migrations/2026_07_25_000001_create_company_opening_hours_table.php`
- Create: `database/migrations/2026_07_25_000002_create_company_socials_table.php`
- Create: `database/migrations/2026_07_25_000003_create_company_faqs_table.php`
- Create: `database/migrations/2026_07_25_000004_create_company_certifications_table.php`
- Create: `database/migrations/2026_07_25_000005_create_company_services_table.php`
- Create: `database/migrations/2026_07_25_000006_create_company_reviews_table.php`

- [ ] **Step 1: Create the six migration files**

`database/migrations/2026_07_25_000001_create_company_opening_hours_table.php`:
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_opening_hours', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week'); // 0 = Monday .. 6 = Sunday
            $table->time('open_time')->nullable();
            $table->time('close_time')->nullable();
            $table->boolean('is_closed')->default(true);
            $table->timestamps();

            $table->unique(['company_id', 'day_of_week']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_opening_hours');
    }
};
```

`database/migrations/2026_07_25_000002_create_company_socials_table.php`:
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_socials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('platform', 20); // facebook, instagram, linkedin, google
            $table->string('url')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'platform']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_socials');
    }
};
```

`database/migrations/2026_07_25_000003_create_company_faqs_table.php`:
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_faqs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('question');
            $table->text('answer');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['company_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_faqs');
    }
};
```

`database/migrations/2026_07_25_000004_create_company_certifications_table.php`:
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_certifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('icon')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['company_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_certifications');
    }
};
```

`database/migrations/2026_07_25_000005_create_company_services_table.php`:
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('icon')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['company_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_services');
    }
};
```

`database/migrations/2026_07_25_000006_create_company_reviews_table.php`:
```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('author_name');
            $table->unsignedTinyInteger('rating'); // 1-5
            $table->text('comment');
            $table->boolean('is_approved')->default(false);
            $table->timestamps();

            $table->index(['company_id', 'is_approved']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_reviews');
    }
};
```

- [ ] **Step 2: Verify migrations run cleanly**

Create a throwaway test to confirm (SQLite in-memory, same as the rest of the suite):
```bash
cat > tests/Feature/_MigrationSmokeTest2.php << 'EOF'
<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class _MigrationSmokeTest2 extends TestCase
{
    use RefreshDatabase;

    public function test_migrations_run_on_sqlite(): void
    {
        $this->assertTrue(true);
    }
}
EOF
php artisan test --filter=_MigrationSmokeTest2
rm tests/Feature/_MigrationSmokeTest2.php
```
Expected: PASS.

- [ ] **Step 3: Commit**

```bash
git add database/migrations/2026_07_25_000001_create_company_opening_hours_table.php \
        database/migrations/2026_07_25_000002_create_company_socials_table.php \
        database/migrations/2026_07_25_000003_create_company_faqs_table.php \
        database/migrations/2026_07_25_000004_create_company_certifications_table.php \
        database/migrations/2026_07_25_000005_create_company_services_table.php \
        database/migrations/2026_07_25_000006_create_company_reviews_table.php
git commit -m "feat: add migrations for opening hours, socials, faqs, certifications, services, reviews"
```

---

### Task 2: Models and Company relations

**Files:**
- Create: `app/Models/CompanyOpeningHour.php`
- Create: `app/Models/CompanySocial.php`
- Create: `app/Models/CompanyFaq.php`
- Create: `app/Models/CompanyCertification.php`
- Create: `app/Models/CompanyService.php`
- Create: `app/Models/CompanyReview.php`
- Modify: `app/Models/Company.php`
- Test: `tests/Feature/CompanyContentRelationsTest.php`

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/CompanyContentRelationsTest.php`:
```php
<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyReview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyContentRelationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_has_all_six_new_relations(): void
    {
        $company = Company::factory()->create();

        $company->openingHours()->create(['day_of_week' => 0, 'is_closed' => true]);
        $company->socials()->create(['platform' => 'facebook', 'url' => 'https://facebook.com/test']);
        $company->faqs()->create(['question' => 'Q?', 'answer' => 'A.', 'sort_order' => 0]);
        $company->certifications()->create(['title' => 'ISO 9001', 'sort_order' => 0]);
        $company->services()->create(['title' => 'Målning', 'sort_order' => 0]);
        $company->reviews()->create(['author_name' => 'Anna', 'rating' => 5, 'comment' => 'Bra!', 'is_approved' => true]);

        $company->refresh();

        $this->assertCount(1, $company->openingHours);
        $this->assertCount(1, $company->socials);
        $this->assertCount(1, $company->faqs);
        $this->assertCount(1, $company->certifications);
        $this->assertCount(1, $company->services);
        $this->assertCount(1, $company->reviews);
    }

    public function test_approved_reviews_relation_only_returns_approved(): void
    {
        $company = Company::factory()->create();

        $company->reviews()->create(['author_name' => 'Approved', 'rating' => 5, 'comment' => 'Good', 'is_approved' => true]);
        $company->reviews()->create(['author_name' => 'Pending', 'rating' => 3, 'comment' => 'Meh', 'is_approved' => false]);

        $this->assertCount(1, $company->approvedReviews);
        $this->assertEquals('Approved', $company->approvedReviews->first()->author_name);
    }

    public function test_average_rating_and_reviews_count_ignore_unapproved(): void
    {
        $company = Company::factory()->create();

        $company->reviews()->create(['author_name' => 'A', 'rating' => 4, 'comment' => '.', 'is_approved' => true]);
        $company->reviews()->create(['author_name' => 'B', 'rating' => 2, 'comment' => '.', 'is_approved' => true]);
        $company->reviews()->create(['author_name' => 'C', 'rating' => 5, 'comment' => '.', 'is_approved' => false]);

        $company->refresh();

        $this->assertEquals(3.0, $company->average_rating);
        $this->assertEquals(2, $company->reviews_count);
    }

    public function test_average_rating_is_null_and_count_is_zero_with_no_approved_reviews(): void
    {
        $company = Company::factory()->create();

        $company->reviews()->create(['author_name' => 'C', 'rating' => 5, 'comment' => '.', 'is_approved' => false]);

        $company->refresh();

        $this->assertNull($company->average_rating);
        $this->assertEquals(0, $company->reviews_count);
    }
}
```

- [ ] **Step 2: Run it to verify it fails**

Run: `php artisan test --filter=CompanyContentRelationsTest`
Expected: FAIL — none of the relation methods exist yet.

- [ ] **Step 3: Create the six models**

`app/Models/CompanyOpeningHour.php`:
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompanyOpeningHour extends Model
{
    use HasFactory;

    protected $fillable = ['company_id', 'day_of_week', 'open_time', 'close_time', 'is_closed'];

    protected $casts = [
        'day_of_week' => 'integer',
        'is_closed'   => 'boolean',
    ];

    // open_time/close_time are deliberately NOT cast to Carbon/datetime: the
    // underlying column is a plain TIME, and Eloquent's datetime cast writes
    // back using the full date format by default, which fights a TIME column.
    // They stay as plain "HH:MM:SS" (or null) strings; the view formats them
    // with substr(), not ->format().

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
```

`app/Models/CompanySocial.php`:
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompanySocial extends Model
{
    use HasFactory;

    protected $fillable = ['company_id', 'platform', 'url'];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
```

`app/Models/CompanyFaq.php`:
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompanyFaq extends Model
{
    use HasFactory;

    protected $fillable = ['company_id', 'question', 'answer', 'sort_order'];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
```

`app/Models/CompanyCertification.php`:
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompanyCertification extends Model
{
    use HasFactory;

    protected $fillable = ['company_id', 'title', 'icon', 'sort_order'];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
```

`app/Models/CompanyService.php`:
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompanyService extends Model
{
    use HasFactory;

    protected $fillable = ['company_id', 'title', 'description', 'icon', 'sort_order'];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
```

`app/Models/CompanyReview.php`:
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompanyReview extends Model
{
    use HasFactory;

    protected $fillable = ['company_id', 'author_name', 'rating', 'comment', 'is_approved'];

    protected $casts = [
        'rating'      => 'integer',
        'is_approved' => 'boolean',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
```

- [ ] **Step 4: Add relations and accessors to `Company`**

In `app/Models/Company.php`, add these relation methods (near `images()`):
```php
    public function openingHours()
    {
        return $this->hasMany(CompanyOpeningHour::class)->orderBy('day_of_week');
    }

    public function socials()
    {
        return $this->hasMany(CompanySocial::class);
    }

    public function faqs()
    {
        return $this->hasMany(CompanyFaq::class)->orderBy('sort_order');
    }

    public function certifications()
    {
        return $this->hasMany(CompanyCertification::class)->orderBy('sort_order');
    }

    public function services()
    {
        return $this->hasMany(CompanyService::class)->orderBy('sort_order');
    }

    public function reviews()
    {
        return $this->hasMany(CompanyReview::class);
    }

    public function approvedReviews()
    {
        return $this->hasMany(CompanyReview::class)->where('is_approved', true);
    }
```

Add these accessors (near `getFullAddressAttribute`):
```php
    public function getAverageRatingAttribute(): ?float
    {
        $avg = $this->approvedReviews()->avg('rating');

        return $avg !== null ? round((float) $avg, 1) : null;
    }

    public function getReviewsCountAttribute(): int
    {
        return $this->approvedReviews()->count();
    }
```

Add the six new model imports don't need explicit `use` statements since they're in the same `App\Models` namespace.

- [ ] **Step 5: Run test to verify it passes**

Run: `php artisan test --filter=CompanyContentRelationsTest`
Expected: PASS (4 tests).

- [ ] **Step 6: Commit**

```bash
git add app/Models/CompanyOpeningHour.php app/Models/CompanySocial.php app/Models/CompanyFaq.php \
        app/Models/CompanyCertification.php app/Models/CompanyService.php app/Models/CompanyReview.php \
        app/Models/Company.php tests/Feature/CompanyContentRelationsTest.php
git commit -m "feat: add models and Company relations for opening hours, socials, faqs, certifications, services, reviews"
```

---

### Task 3: Factories for the six new models

**Files:**
- Create: `database/factories/CompanyOpeningHourFactory.php`
- Create: `database/factories/CompanySocialFactory.php`
- Create: `database/factories/CompanyFaqFactory.php`
- Create: `database/factories/CompanyCertificationFactory.php`
- Create: `database/factories/CompanyServiceFactory.php`
- Create: `database/factories/CompanyReviewFactory.php`

These are needed by every subsequent task's tests. No behavior to TDD here (pure factory scaffolding, matching the `CompanyFactory`/`PostalCodeCoordinateFactory` precedent) — write directly and verify with a quick sanity test.

- [ ] **Step 1: Create the six factories**

`database/factories/CompanyOpeningHourFactory.php`:
```php
<?php

namespace Database\Factories;

use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\CompanyOpeningHour>
 */
class CompanyOpeningHourFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id'  => Company::factory(),
            'day_of_week' => fake()->numberBetween(0, 6),
            'open_time'   => '09:00:00',
            'close_time'  => '17:00:00',
            'is_closed'   => false,
        ];
    }

    public function closed(): static
    {
        return $this->state(fn () => [
            'open_time'  => null,
            'close_time' => null,
            'is_closed'  => true,
        ]);
    }
}
```

`database/factories/CompanySocialFactory.php`:
```php
<?php

namespace Database\Factories;

use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\CompanySocial>
 */
class CompanySocialFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'platform'   => fake()->randomElement(['facebook', 'instagram', 'linkedin', 'google']),
            'url'        => fake()->url(),
        ];
    }
}
```

`database/factories/CompanyFaqFactory.php`:
```php
<?php

namespace Database\Factories;

use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\CompanyFaq>
 */
class CompanyFaqFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'question'   => fake()->sentence() . '?',
            'answer'     => fake()->paragraph(),
            'sort_order' => 0,
        ];
    }
}
```

`database/factories/CompanyCertificationFactory.php`:
```php
<?php

namespace Database\Factories;

use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\CompanyCertification>
 */
class CompanyCertificationFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'title'      => fake()->randomElement(['ISO 9001', 'ISO 14001', 'Auktoriserad F-skatt', 'Säker Vatten']),
            'icon'       => 'bi-patch-check-fill',
            'sort_order' => 0,
        ];
    }
}
```

`database/factories/CompanyServiceFactory.php`:
```php
<?php

namespace Database\Factories;

use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\CompanyService>
 */
class CompanyServiceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id'  => Company::factory(),
            'title'       => fake()->words(2, true),
            'description' => fake()->sentence(),
            'icon'        => 'bi-tools',
            'sort_order'  => 0,
        ];
    }
}
```

`database/factories/CompanyReviewFactory.php`:
```php
<?php

namespace Database\Factories;

use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\CompanyReview>
 */
class CompanyReviewFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id'  => Company::factory(),
            'author_name' => fake()->name(),
            'rating'      => fake()->numberBetween(1, 5),
            'comment'     => fake()->paragraph(),
            'is_approved' => false,
        ];
    }

    public function approved(): static
    {
        return $this->state(fn () => ['is_approved' => true]);
    }
}
```

- [ ] **Step 2: Sanity-check with a quick test**

Create `tests/Unit/NewContentFactoriesTest.php`:
```php
<?php

namespace Tests\Unit;

use App\Models\CompanyCertification;
use App\Models\CompanyFaq;
use App\Models\CompanyOpeningHour;
use App\Models\CompanyReview;
use App\Models\CompanyService;
use App\Models\CompanySocial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NewContentFactoriesTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_six_factories_create_valid_records(): void
    {
        $this->assertNotNull(CompanyOpeningHour::factory()->create());
        $this->assertNotNull(CompanySocial::factory()->create());
        $this->assertNotNull(CompanyFaq::factory()->create());
        $this->assertNotNull(CompanyCertification::factory()->create());
        $this->assertNotNull(CompanyService::factory()->create());
        $this->assertNotNull(CompanyReview::factory()->create());
    }
}
```

Run: `php artisan test --filter=NewContentFactoriesTest`
Expected: PASS.

- [ ] **Step 3: Commit**

```bash
git add database/factories/CompanyOpeningHourFactory.php database/factories/CompanySocialFactory.php \
        database/factories/CompanyFaqFactory.php database/factories/CompanyCertificationFactory.php \
        database/factories/CompanyServiceFactory.php database/factories/CompanyReviewFactory.php \
        tests/Unit/NewContentFactoriesTest.php
git commit -m "test: add factories for opening hours, socials, faqs, certifications, services, reviews"
```

---

### Task 4: Admin FAQ CRUD (`Admin\CompanyFaqController`)

**Files:**
- Create: `app/Http/Controllers/Admin/CompanyFaqController.php`
- Create: `resources/views/admin/companies/faqs/create.blade.php`
- Create: `resources/views/admin/companies/faqs/edit.blade.php`
- Create: `resources/views/admin/companies/faqs/_form.blade.php`
- Modify: `routes/web.php`
- Modify: `lang/en/admin.php`, `lang/sv/admin.php`
- Test: `tests/Feature/Admin/CompanyFaqControllerTest.php`

This is the reference implementation for Tasks 5 and 6 (certifications, services), which follow the identical shape.

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/Admin/CompanyFaqControllerTest.php`:
```php
<?php

namespace Tests\Feature\Admin;

use App\Models\Company;
use App\Models\CompanyFaq;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyFaqControllerTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create();
    }

    public function test_guest_cannot_access_faq_routes(): void
    {
        $company = Company::factory()->create();

        $this->get(route('admin.companies.faqs.create', $company))->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_create_a_faq(): void
    {
        $company = Company::factory()->create();

        $response = $this->actingAs($this->admin(), 'admin')->post(
            route('admin.companies.faqs.store', $company),
            ['question' => 'Vad kostar det?', 'answer' => 'Det beror på.', 'sort_order' => 1]
        );

        $response->assertRedirect(route('admin.companies.show', $company));
        $this->assertDatabaseHas('company_faqs', [
            'company_id' => $company->id,
            'question'   => 'Vad kostar det?',
        ]);
    }

    public function test_admin_can_update_a_faq(): void
    {
        $company = Company::factory()->create();
        $faq = CompanyFaq::factory()->create(['company_id' => $company->id, 'question' => 'Old?']);

        $response = $this->actingAs($this->admin(), 'admin')->put(
            route('admin.companies.faqs.update', [$company, $faq]),
            ['question' => 'New?', 'answer' => $faq->answer, 'sort_order' => 0]
        );

        $response->assertRedirect(route('admin.companies.show', $company));
        $this->assertDatabaseHas('company_faqs', ['id' => $faq->id, 'question' => 'New?']);
    }

    public function test_admin_can_delete_a_faq(): void
    {
        $company = Company::factory()->create();
        $faq = CompanyFaq::factory()->create(['company_id' => $company->id]);

        $response = $this->actingAs($this->admin(), 'admin')->delete(
            route('admin.companies.faqs.destroy', [$company, $faq])
        );

        $response->assertRedirect(route('admin.companies.show', $company));
        $this->assertDatabaseMissing('company_faqs', ['id' => $faq->id]);
    }

    public function test_cannot_update_a_faq_belonging_to_a_different_company(): void
    {
        $company = Company::factory()->create();
        $otherCompany = Company::factory()->create();
        $faq = CompanyFaq::factory()->create(['company_id' => $otherCompany->id]);

        $response = $this->actingAs($this->admin(), 'admin')->put(
            route('admin.companies.faqs.update', [$company, $faq]),
            ['question' => 'Hacked?', 'answer' => 'x', 'sort_order' => 0]
        );

        $response->assertStatus(404);
    }
}
```

Check first how the existing `Admin\CompanyController` tests (if any exist) authenticate — search for `'admin'` guard usage or an `admin` middleware check in `app/Http/Middleware/`. If no `User` factory / admin guard test precedent exists yet, read `app/Http/Middleware/*Admin*.php` and `config/auth.php` to find the correct guard name and adjust `actingAs($this->admin(), 'admin')` to match (it might just be the default `web` guard with a `role` column, or a dedicated `admin` guard — use whatever the existing `Admin\AuthController`/middleware actually checks).

- [ ] **Step 2: Run it to verify it fails**

Run: `php artisan test --filter=CompanyFaqControllerTest`
Expected: FAIL — routes/controller don't exist yet.

- [ ] **Step 3: Implement the controller**

Create `app/Http/Controllers/Admin/CompanyFaqController.php`:
```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanyFaq;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CompanyFaqController extends Controller
{
    public function create(Company $company): View
    {
        return view('admin.companies.faqs.create', compact('company'));
    }

    public function store(Request $request, Company $company): RedirectResponse
    {
        $data = $this->validateFaq($request);
        $data['company_id'] = $company->id;

        CompanyFaq::create($data);

        return redirect()->route('admin.companies.show', $company)
            ->with('success', __('admin.faq_created'));
    }

    public function edit(Company $company, CompanyFaq $faq): View
    {
        abort_if($faq->company_id !== $company->id, 404);

        return view('admin.companies.faqs.edit', compact('company', 'faq'));
    }

    public function update(Request $request, Company $company, CompanyFaq $faq): RedirectResponse
    {
        abort_if($faq->company_id !== $company->id, 404);

        $faq->update($this->validateFaq($request));

        return redirect()->route('admin.companies.show', $company)
            ->with('success', __('admin.faq_updated'));
    }

    public function destroy(Company $company, CompanyFaq $faq): RedirectResponse
    {
        abort_if($faq->company_id !== $company->id, 404);

        $faq->delete();

        return redirect()->route('admin.companies.show', $company)
            ->with('success', __('admin.faq_deleted'));
    }

    private function validateFaq(Request $request): array
    {
        return $request->validate([
            'question'   => ['required', 'string', 'max:255'],
            'answer'     => ['required', 'string'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);
    }
}
```

- [ ] **Step 4: Add routes**

In `routes/web.php`, inside the existing protected admin group (right after the `companies.financials.*` routes), add:
```php
        // Company FAQs (nested under companies)
        Route::get('/companies/{company}/faqs/create',        [CompanyFaqController::class, 'create'])->name('companies.faqs.create');
        Route::post('/companies/{company}/faqs',               [CompanyFaqController::class, 'store'])->name('companies.faqs.store');
        Route::get('/companies/{company}/faqs/{faq}/edit',     [CompanyFaqController::class, 'edit'])->name('companies.faqs.edit');
        Route::put('/companies/{company}/faqs/{faq}',          [CompanyFaqController::class, 'update'])->name('companies.faqs.update');
        Route::delete('/companies/{company}/faqs/{faq}',       [CompanyFaqController::class, 'destroy'])->name('companies.faqs.destroy');
```
Add the import at the top of `routes/web.php`: `use App\Http\Controllers\Admin\CompanyFaqController;`

- [ ] **Step 5: Add translation keys**

In `lang/en/admin.php`, add (near the `fin_*` keys):
```php
    'faq_created'        => 'FAQ added.',
    'faq_updated'        => 'FAQ updated.',
    'faq_deleted'        => 'FAQ deleted.',
    'faq_add_title'      => 'Add FAQ',
    'faq_add_heading'    => 'Add FAQ',
    'faq_edit_title'     => 'Edit FAQ',
    'faq_edit_heading'   => 'Edit FAQ',
    'faq_question'       => 'Question',
    'faq_answer'         => 'Answer',
    'faq_sort_order'     => 'Sort order',
    'faq_confirm_delete' => 'Delete this FAQ?',
    'section_faqs'       => 'FAQ',
    'faq_add_btn'        => 'Add FAQ',
    'faq_empty'          => 'No FAQs yet.',
```
In `lang/sv/admin.php`, add the Swedish equivalents:
```php
    'faq_created'        => 'FAQ tillagd.',
    'faq_updated'        => 'FAQ uppdaterad.',
    'faq_deleted'        => 'FAQ borttagen.',
    'faq_add_title'      => 'Lägg till FAQ',
    'faq_add_heading'    => 'Lägg till FAQ',
    'faq_edit_title'     => 'Redigera FAQ',
    'faq_edit_heading'   => 'Redigera FAQ',
    'faq_question'       => 'Fråga',
    'faq_answer'         => 'Svar',
    'faq_sort_order'     => 'Sorteringsordning',
    'faq_confirm_delete' => 'Ta bort denna FAQ?',
    'section_faqs'       => 'FAQ',
    'faq_add_btn'        => 'Lägg till FAQ',
    'faq_empty'          => 'Inga FAQ ännu.',
```
(Read both files fully first to find the exact right insertion point and confirm neither key already exists.)

- [ ] **Step 6: Create the views**

`resources/views/admin/companies/faqs/_form.blade.php`:
```blade
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-semibold">
        <i class="bi bi-question-circle me-2 text-primary"></i>{{ __('admin.section_faqs') }}
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-12">
                <label class="form-label small fw-medium">{{ __('admin.faq_question') }} <span class="text-danger">*</span></label>
                <input type="text" name="question" class="form-control @error('question') is-invalid @enderror"
                       value="{{ old('question', $faq->question ?? '') }}" required>
                @error('question')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12">
                <label class="form-label small fw-medium">{{ __('admin.faq_answer') }} <span class="text-danger">*</span></label>
                <textarea name="answer" rows="4" class="form-control @error('answer') is-invalid @enderror" required>{{ old('answer', $faq->answer ?? '') }}</textarea>
                @error('answer')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-medium">{{ __('admin.faq_sort_order') }}</label>
                <input type="number" name="sort_order" class="form-control" min="0" max="9999"
                       value="{{ old('sort_order', $faq->sort_order ?? 0) }}">
            </div>
        </div>
    </div>
</div>
```

`resources/views/admin/companies/faqs/create.blade.php`:
```blade
@extends('layouts.admin')

@section('title', __('admin.faq_add_title'))

@section('content')
<div class="mb-3 d-flex align-items-center gap-2">
    <a href="{{ route('admin.companies.show', $company) }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>{{ __('admin.btn_back') }}
    </a>
    <h5 class="mb-0 fw-semibold">
        {{ __('admin.faq_add_heading') }}
        <span class="text-muted fw-normal small">&mdash; {{ $company->company_name }}</span>
    </h5>
</div>

@if($errors->any())
<div class="alert alert-danger py-2 small mb-3">
    <ul class="mb-0 ps-3">
        @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
    </ul>
</div>
@endif

<form method="POST" action="{{ route('admin.companies.faqs.store', $company) }}">
    @csrf
    @php $faq = new \App\Models\CompanyFaq(); @endphp
    @include('admin.companies.faqs._form')
    <div class="d-flex gap-2 mt-2">
        <button type="submit" class="btn btn-primary">
            <i class="bi bi-check-lg me-1"></i>{{ __('admin.btn_save') }}
        </button>
        <a href="{{ route('admin.companies.show', $company) }}" class="btn btn-outline-secondary">{{ __('admin.btn_cancel') }}</a>
    </div>
</form>
@endsection
```

`resources/views/admin/companies/faqs/edit.blade.php`:
```blade
@extends('layouts.admin')

@section('title', __('admin.faq_edit_title'))

@section('content')
<div class="mb-3 d-flex align-items-center gap-2">
    <a href="{{ route('admin.companies.show', $company) }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>{{ __('admin.btn_back') }}
    </a>
    <h5 class="mb-0 fw-semibold">
        {{ __('admin.faq_edit_heading') }}
        <span class="text-muted fw-normal small">&mdash; {{ $company->company_name }}</span>
    </h5>
</div>

@if($errors->any())
<div class="alert alert-danger py-2 small mb-3">
    <ul class="mb-0 ps-3">
        @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
    </ul>
</div>
@endif

<form method="POST" action="{{ route('admin.companies.faqs.update', [$company, $faq]) }}">
    @csrf
    @method('PUT')
    @include('admin.companies.faqs._form')
    <div class="d-flex gap-2 mt-2">
        <button type="submit" class="btn btn-primary">
            <i class="bi bi-check-lg me-1"></i>{{ __('admin.btn_save') }}
        </button>
        <a href="{{ route('admin.companies.show', $company) }}" class="btn btn-outline-secondary">{{ __('admin.btn_cancel') }}</a>
    </div>
</form>
@endsection
```

- [ ] **Step 7: Run test to verify it passes**

Run: `php artisan test --filter=CompanyFaqControllerTest`
Expected: PASS (5 tests). If the guest/auth test fails because of a wrong guard name or redirect target, read `app/Http/Middleware` and `routes/web.php`'s admin login routes to find the correct expectation and fix the test (not the middleware).

- [ ] **Step 8: Commit**

```bash
git add app/Http/Controllers/Admin/CompanyFaqController.php resources/views/admin/companies/faqs/ \
        routes/web.php lang/en/admin.php lang/sv/admin.php tests/Feature/Admin/CompanyFaqControllerTest.php
git commit -m "feat: add admin FAQ CRUD"
```

---

### Task 5: Admin Certifications CRUD (`Admin\CompanyCertificationController`)

**Files:**
- Create: `app/Http/Controllers/Admin/CompanyCertificationController.php`
- Create: `resources/views/admin/companies/certifications/create.blade.php`
- Create: `resources/views/admin/companies/certifications/edit.blade.php`
- Create: `resources/views/admin/companies/certifications/_form.blade.php`
- Modify: `routes/web.php`
- Modify: `lang/en/admin.php`, `lang/sv/admin.php`
- Test: `tests/Feature/Admin/CompanyCertificationControllerTest.php`

Same shape as Task 4, applied to certifications (`title`, `icon`, `sort_order` instead of `question`/`answer`).

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/Admin/CompanyCertificationControllerTest.php`:
```php
<?php

namespace Tests\Feature\Admin;

use App\Models\Company;
use App\Models\CompanyCertification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyCertificationControllerTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create();
    }

    public function test_guest_cannot_access_certification_routes(): void
    {
        $company = Company::factory()->create();

        $this->get(route('admin.companies.certifications.create', $company))->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_create_a_certification(): void
    {
        $company = Company::factory()->create();

        $response = $this->actingAs($this->admin(), 'admin')->post(
            route('admin.companies.certifications.store', $company),
            ['title' => 'ISO 9001', 'icon' => 'bi-patch-check-fill', 'sort_order' => 1]
        );

        $response->assertRedirect(route('admin.companies.show', $company));
        $this->assertDatabaseHas('company_certifications', [
            'company_id' => $company->id,
            'title'      => 'ISO 9001',
        ]);
    }

    public function test_admin_can_update_a_certification(): void
    {
        $company = Company::factory()->create();
        $cert = CompanyCertification::factory()->create(['company_id' => $company->id, 'title' => 'Old']);

        $response = $this->actingAs($this->admin(), 'admin')->put(
            route('admin.companies.certifications.update', [$company, $cert]),
            ['title' => 'New', 'icon' => $cert->icon, 'sort_order' => 0]
        );

        $response->assertRedirect(route('admin.companies.show', $company));
        $this->assertDatabaseHas('company_certifications', ['id' => $cert->id, 'title' => 'New']);
    }

    public function test_admin_can_delete_a_certification(): void
    {
        $company = Company::factory()->create();
        $cert = CompanyCertification::factory()->create(['company_id' => $company->id]);

        $response = $this->actingAs($this->admin(), 'admin')->delete(
            route('admin.companies.certifications.destroy', [$company, $cert])
        );

        $response->assertRedirect(route('admin.companies.show', $company));
        $this->assertDatabaseMissing('company_certifications', ['id' => $cert->id]);
    }

    public function test_cannot_update_a_certification_belonging_to_a_different_company(): void
    {
        $company = Company::factory()->create();
        $otherCompany = Company::factory()->create();
        $cert = CompanyCertification::factory()->create(['company_id' => $otherCompany->id]);

        $response = $this->actingAs($this->admin(), 'admin')->put(
            route('admin.companies.certifications.update', [$company, $cert]),
            ['title' => 'Hacked', 'icon' => 'x', 'sort_order' => 0]
        );

        $response->assertStatus(404);
    }
}
```

- [ ] **Step 2: Run to verify it fails**

Run: `php artisan test --filter=CompanyCertificationControllerTest`
Expected: FAIL.

- [ ] **Step 3: Implement the controller**

Create `app/Http/Controllers/Admin/CompanyCertificationController.php`:
```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanyCertification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CompanyCertificationController extends Controller
{
    public function create(Company $company): View
    {
        return view('admin.companies.certifications.create', compact('company'));
    }

    public function store(Request $request, Company $company): RedirectResponse
    {
        $data = $this->validateCertification($request);
        $data['company_id'] = $company->id;

        CompanyCertification::create($data);

        return redirect()->route('admin.companies.show', $company)
            ->with('success', __('admin.cert_created'));
    }

    public function edit(Company $company, CompanyCertification $certification): View
    {
        abort_if($certification->company_id !== $company->id, 404);

        return view('admin.companies.certifications.edit', compact('company', 'certification'));
    }

    public function update(Request $request, Company $company, CompanyCertification $certification): RedirectResponse
    {
        abort_if($certification->company_id !== $company->id, 404);

        $certification->update($this->validateCertification($request));

        return redirect()->route('admin.companies.show', $company)
            ->with('success', __('admin.cert_updated'));
    }

    public function destroy(Company $company, CompanyCertification $certification): RedirectResponse
    {
        abort_if($certification->company_id !== $company->id, 404);

        $certification->delete();

        return redirect()->route('admin.companies.show', $company)
            ->with('success', __('admin.cert_deleted'));
    }

    private function validateCertification(Request $request): array
    {
        return $request->validate([
            'title'      => ['required', 'string', 'max:255'],
            'icon'       => ['nullable', 'string', 'max:100'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);
    }
}
```

- [ ] **Step 4: Add routes**

In `routes/web.php`, after the FAQ routes:
```php
        // Company Certifications (nested under companies)
        Route::get('/companies/{company}/certifications/create',            [CompanyCertificationController::class, 'create'])->name('companies.certifications.create');
        Route::post('/companies/{company}/certifications',                   [CompanyCertificationController::class, 'store'])->name('companies.certifications.store');
        Route::get('/companies/{company}/certifications/{certification}/edit', [CompanyCertificationController::class, 'edit'])->name('companies.certifications.edit');
        Route::put('/companies/{company}/certifications/{certification}',    [CompanyCertificationController::class, 'update'])->name('companies.certifications.update');
        Route::delete('/companies/{company}/certifications/{certification}', [CompanyCertificationController::class, 'destroy'])->name('companies.certifications.destroy');
```
Add import: `use App\Http\Controllers\Admin\CompanyCertificationController;`

- [ ] **Step 5: Add translation keys**

`lang/en/admin.php`:
```php
    'cert_created'        => 'Certification added.',
    'cert_updated'        => 'Certification updated.',
    'cert_deleted'        => 'Certification deleted.',
    'cert_add_title'      => 'Add Certification',
    'cert_add_heading'    => 'Add Certification',
    'cert_edit_title'     => 'Edit Certification',
    'cert_edit_heading'   => 'Edit Certification',
    'cert_title'          => 'Title',
    'cert_icon'           => 'Icon (Bootstrap Icons class)',
    'cert_sort_order'     => 'Sort order',
    'cert_confirm_delete' => 'Delete this certification?',
    'section_certifications' => 'Certifications',
    'cert_add_btn'        => 'Add Certification',
    'cert_empty'          => 'No certifications yet.',
```
`lang/sv/admin.php`:
```php
    'cert_created'        => 'Certifiering tillagd.',
    'cert_updated'        => 'Certifiering uppdaterad.',
    'cert_deleted'        => 'Certifiering borttagen.',
    'cert_add_title'      => 'Lägg till certifiering',
    'cert_add_heading'    => 'Lägg till certifiering',
    'cert_edit_title'     => 'Redigera certifiering',
    'cert_edit_heading'   => 'Redigera certifiering',
    'cert_title'          => 'Titel',
    'cert_icon'           => 'Ikon (Bootstrap Icons-klass)',
    'cert_sort_order'     => 'Sorteringsordning',
    'cert_confirm_delete' => 'Ta bort denna certifiering?',
    'section_certifications' => 'Certifieringar',
    'cert_add_btn'        => 'Lägg till certifiering',
    'cert_empty'          => 'Inga certifieringar ännu.',
```

- [ ] **Step 6: Create the views**

`resources/views/admin/companies/certifications/_form.blade.php`:
```blade
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-semibold">
        <i class="bi bi-patch-check me-2 text-primary"></i>{{ __('admin.section_certifications') }}
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-8">
                <label class="form-label small fw-medium">{{ __('admin.cert_title') }} <span class="text-danger">*</span></label>
                <input type="text" name="title" class="form-control @error('title') is-invalid @enderror"
                       value="{{ old('title', $certification->title ?? '') }}" required>
                @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-medium">{{ __('admin.cert_icon') }}</label>
                <input type="text" name="icon" class="form-control" placeholder="bi-patch-check-fill"
                       value="{{ old('icon', $certification->icon ?? '') }}">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-medium">{{ __('admin.cert_sort_order') }}</label>
                <input type="number" name="sort_order" class="form-control" min="0" max="9999"
                       value="{{ old('sort_order', $certification->sort_order ?? 0) }}">
            </div>
        </div>
    </div>
</div>
```

`resources/views/admin/companies/certifications/create.blade.php`:
```blade
@extends('layouts.admin')

@section('title', __('admin.cert_add_title'))

@section('content')
<div class="mb-3 d-flex align-items-center gap-2">
    <a href="{{ route('admin.companies.show', $company) }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>{{ __('admin.btn_back') }}
    </a>
    <h5 class="mb-0 fw-semibold">
        {{ __('admin.cert_add_heading') }}
        <span class="text-muted fw-normal small">&mdash; {{ $company->company_name }}</span>
    </h5>
</div>

@if($errors->any())
<div class="alert alert-danger py-2 small mb-3">
    <ul class="mb-0 ps-3">
        @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
    </ul>
</div>
@endif

<form method="POST" action="{{ route('admin.companies.certifications.store', $company) }}">
    @csrf
    @php $certification = new \App\Models\CompanyCertification(); @endphp
    @include('admin.companies.certifications._form')
    <div class="d-flex gap-2 mt-2">
        <button type="submit" class="btn btn-primary">
            <i class="bi bi-check-lg me-1"></i>{{ __('admin.btn_save') }}
        </button>
        <a href="{{ route('admin.companies.show', $company) }}" class="btn btn-outline-secondary">{{ __('admin.btn_cancel') }}</a>
    </div>
</form>
@endsection
```

`resources/views/admin/companies/certifications/edit.blade.php`:
```blade
@extends('layouts.admin')

@section('title', __('admin.cert_edit_title'))

@section('content')
<div class="mb-3 d-flex align-items-center gap-2">
    <a href="{{ route('admin.companies.show', $company) }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>{{ __('admin.btn_back') }}
    </a>
    <h5 class="mb-0 fw-semibold">
        {{ __('admin.cert_edit_heading') }}
        <span class="text-muted fw-normal small">&mdash; {{ $company->company_name }}</span>
    </h5>
</div>

@if($errors->any())
<div class="alert alert-danger py-2 small mb-3">
    <ul class="mb-0 ps-3">
        @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
    </ul>
</div>
@endif

<form method="POST" action="{{ route('admin.companies.certifications.update', [$company, $certification]) }}">
    @csrf
    @method('PUT')
    @include('admin.companies.certifications._form')
    <div class="d-flex gap-2 mt-2">
        <button type="submit" class="btn btn-primary">
            <i class="bi bi-check-lg me-1"></i>{{ __('admin.btn_save') }}
        </button>
        <a href="{{ route('admin.companies.show', $company) }}" class="btn btn-outline-secondary">{{ __('admin.btn_cancel') }}</a>
    </div>
</form>
@endsection
```

- [ ] **Step 7: Run test to verify it passes**

Run: `php artisan test --filter=CompanyCertificationControllerTest`
Expected: PASS (5 tests).

- [ ] **Step 8: Commit**

```bash
git add app/Http/Controllers/Admin/CompanyCertificationController.php resources/views/admin/companies/certifications/ \
        routes/web.php lang/en/admin.php lang/sv/admin.php tests/Feature/Admin/CompanyCertificationControllerTest.php
git commit -m "feat: add admin certifications CRUD"
```

---

### Task 6: Admin Services CRUD (`Admin\CompanyServiceController`)

**Files:**
- Create: `app/Http/Controllers/Admin/CompanyServiceController.php`
- Create: `resources/views/admin/companies/services/create.blade.php`
- Create: `resources/views/admin/companies/services/edit.blade.php`
- Create: `resources/views/admin/companies/services/_form.blade.php`
- Modify: `routes/web.php`
- Modify: `lang/en/admin.php`, `lang/sv/admin.php`
- Test: `tests/Feature/Admin/CompanyServiceControllerTest.php`

Same shape as Task 4/5, applied to services (`title`, `description`, `icon`, `sort_order`).

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/Admin/CompanyServiceControllerTest.php`:
```php
<?php

namespace Tests\Feature\Admin;

use App\Models\Company;
use App\Models\CompanyService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyServiceControllerTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create();
    }

    public function test_guest_cannot_access_service_routes(): void
    {
        $company = Company::factory()->create();

        $this->get(route('admin.companies.services.create', $company))->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_create_a_service(): void
    {
        $company = Company::factory()->create();

        $response = $this->actingAs($this->admin(), 'admin')->post(
            route('admin.companies.services.store', $company),
            ['title' => 'Avloppsspolning', 'description' => 'Högtrycksspolning', 'icon' => 'bi-droplet', 'sort_order' => 1]
        );

        $response->assertRedirect(route('admin.companies.show', $company));
        $this->assertDatabaseHas('company_services', [
            'company_id' => $company->id,
            'title'      => 'Avloppsspolning',
        ]);
    }

    public function test_admin_can_update_a_service(): void
    {
        $company = Company::factory()->create();
        $service = CompanyService::factory()->create(['company_id' => $company->id, 'title' => 'Old']);

        $response = $this->actingAs($this->admin(), 'admin')->put(
            route('admin.companies.services.update', [$company, $service]),
            ['title' => 'New', 'description' => $service->description, 'icon' => $service->icon, 'sort_order' => 0]
        );

        $response->assertRedirect(route('admin.companies.show', $company));
        $this->assertDatabaseHas('company_services', ['id' => $service->id, 'title' => 'New']);
    }

    public function test_admin_can_delete_a_service(): void
    {
        $company = Company::factory()->create();
        $service = CompanyService::factory()->create(['company_id' => $company->id]);

        $response = $this->actingAs($this->admin(), 'admin')->delete(
            route('admin.companies.services.destroy', [$company, $service])
        );

        $response->assertRedirect(route('admin.companies.show', $company));
        $this->assertDatabaseMissing('company_services', ['id' => $service->id]);
    }

    public function test_cannot_update_a_service_belonging_to_a_different_company(): void
    {
        $company = Company::factory()->create();
        $otherCompany = Company::factory()->create();
        $service = CompanyService::factory()->create(['company_id' => $otherCompany->id]);

        $response = $this->actingAs($this->admin(), 'admin')->put(
            route('admin.companies.services.update', [$company, $service]),
            ['title' => 'Hacked', 'description' => 'x', 'icon' => 'x', 'sort_order' => 0]
        );

        $response->assertStatus(404);
    }
}
```

- [ ] **Step 2: Run to verify it fails**

Run: `php artisan test --filter=CompanyServiceControllerTest`
Expected: FAIL.

- [ ] **Step 3: Implement the controller**

Create `app/Http/Controllers/Admin/CompanyServiceController.php`:
```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanyService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CompanyServiceController extends Controller
{
    public function create(Company $company): View
    {
        return view('admin.companies.services.create', compact('company'));
    }

    public function store(Request $request, Company $company): RedirectResponse
    {
        $data = $this->validateService($request);
        $data['company_id'] = $company->id;

        CompanyService::create($data);

        return redirect()->route('admin.companies.show', $company)
            ->with('success', __('admin.service_created'));
    }

    public function edit(Company $company, CompanyService $service): View
    {
        abort_if($service->company_id !== $company->id, 404);

        return view('admin.companies.services.edit', compact('company', 'service'));
    }

    public function update(Request $request, Company $company, CompanyService $service): RedirectResponse
    {
        abort_if($service->company_id !== $company->id, 404);

        $service->update($this->validateService($request));

        return redirect()->route('admin.companies.show', $company)
            ->with('success', __('admin.service_updated'));
    }

    public function destroy(Company $company, CompanyService $service): RedirectResponse
    {
        abort_if($service->company_id !== $company->id, 404);

        $service->delete();

        return redirect()->route('admin.companies.show', $company)
            ->with('success', __('admin.service_deleted'));
    }

    private function validateService(Request $request): array
    {
        return $request->validate([
            'title'       => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'icon'        => ['nullable', 'string', 'max:100'],
            'sort_order'  => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);
    }
}
```

- [ ] **Step 4: Add routes**

In `routes/web.php`, after the certifications routes:
```php
        // Company Services (nested under companies)
        Route::get('/companies/{company}/services/create',         [CompanyServiceController::class, 'create'])->name('companies.services.create');
        Route::post('/companies/{company}/services',                 [CompanyServiceController::class, 'store'])->name('companies.services.store');
        Route::get('/companies/{company}/services/{service}/edit',  [CompanyServiceController::class, 'edit'])->name('companies.services.edit');
        Route::put('/companies/{company}/services/{service}',       [CompanyServiceController::class, 'update'])->name('companies.services.update');
        Route::delete('/companies/{company}/services/{service}',    [CompanyServiceController::class, 'destroy'])->name('companies.services.destroy');
```
Add import: `use App\Http\Controllers\Admin\CompanyServiceController;`

- [ ] **Step 5: Add translation keys**

`lang/en/admin.php`:
```php
    'service_created'        => 'Service added.',
    'service_updated'        => 'Service updated.',
    'service_deleted'        => 'Service deleted.',
    'service_add_title'      => 'Add Service',
    'service_add_heading'    => 'Add Service',
    'service_edit_title'     => 'Edit Service',
    'service_edit_heading'   => 'Edit Service',
    'service_title'          => 'Title',
    'service_description'    => 'Description',
    'service_icon'           => 'Icon (Bootstrap Icons class)',
    'service_sort_order'     => 'Sort order',
    'service_confirm_delete' => 'Delete this service?',
    'section_services'       => 'Services',
    'service_add_btn'        => 'Add Service',
    'service_empty'          => 'No services yet.',
```
`lang/sv/admin.php`:
```php
    'service_created'        => 'Tjänst tillagd.',
    'service_updated'        => 'Tjänst uppdaterad.',
    'service_deleted'        => 'Tjänst borttagen.',
    'service_add_title'      => 'Lägg till tjänst',
    'service_add_heading'    => 'Lägg till tjänst',
    'service_edit_title'     => 'Redigera tjänst',
    'service_edit_heading'   => 'Redigera tjänst',
    'service_title'          => 'Titel',
    'service_description'    => 'Beskrivning',
    'service_icon'           => 'Ikon (Bootstrap Icons-klass)',
    'service_sort_order'     => 'Sorteringsordning',
    'service_confirm_delete' => 'Ta bort denna tjänst?',
    'section_services'       => 'Tjänster',
    'service_add_btn'        => 'Lägg till tjänst',
    'service_empty'          => 'Inga tjänster ännu.',
```

- [ ] **Step 6: Create the views**

`resources/views/admin/companies/services/_form.blade.php`:
```blade
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-semibold">
        <i class="bi bi-tools me-2 text-primary"></i>{{ __('admin.section_services') }}
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-8">
                <label class="form-label small fw-medium">{{ __('admin.service_title') }} <span class="text-danger">*</span></label>
                <input type="text" name="title" class="form-control @error('title') is-invalid @enderror"
                       value="{{ old('title', $service->title ?? '') }}" required>
                @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-medium">{{ __('admin.service_icon') }}</label>
                <input type="text" name="icon" class="form-control" placeholder="bi-tools"
                       value="{{ old('icon', $service->icon ?? '') }}">
            </div>
            <div class="col-12">
                <label class="form-label small fw-medium">{{ __('admin.service_description') }}</label>
                <textarea name="description" rows="3" class="form-control" maxlength="1000">{{ old('description', $service->description ?? '') }}</textarea>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-medium">{{ __('admin.service_sort_order') }}</label>
                <input type="number" name="sort_order" class="form-control" min="0" max="9999"
                       value="{{ old('sort_order', $service->sort_order ?? 0) }}">
            </div>
        </div>
    </div>
</div>
```

`resources/views/admin/companies/services/create.blade.php`:
```blade
@extends('layouts.admin')

@section('title', __('admin.service_add_title'))

@section('content')
<div class="mb-3 d-flex align-items-center gap-2">
    <a href="{{ route('admin.companies.show', $company) }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>{{ __('admin.btn_back') }}
    </a>
    <h5 class="mb-0 fw-semibold">
        {{ __('admin.service_add_heading') }}
        <span class="text-muted fw-normal small">&mdash; {{ $company->company_name }}</span>
    </h5>
</div>

@if($errors->any())
<div class="alert alert-danger py-2 small mb-3">
    <ul class="mb-0 ps-3">
        @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
    </ul>
</div>
@endif

<form method="POST" action="{{ route('admin.companies.services.store', $company) }}">
    @csrf
    @php $service = new \App\Models\CompanyService(); @endphp
    @include('admin.companies.services._form')
    <div class="d-flex gap-2 mt-2">
        <button type="submit" class="btn btn-primary">
            <i class="bi bi-check-lg me-1"></i>{{ __('admin.btn_save') }}
        </button>
        <a href="{{ route('admin.companies.show', $company) }}" class="btn btn-outline-secondary">{{ __('admin.btn_cancel') }}</a>
    </div>
</form>
@endsection
```

`resources/views/admin/companies/services/edit.blade.php`:
```blade
@extends('layouts.admin')

@section('title', __('admin.service_edit_title'))

@section('content')
<div class="mb-3 d-flex align-items-center gap-2">
    <a href="{{ route('admin.companies.show', $company) }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>{{ __('admin.btn_back') }}
    </a>
    <h5 class="mb-0 fw-semibold">
        {{ __('admin.service_edit_heading') }}
        <span class="text-muted fw-normal small">&mdash; {{ $company->company_name }}</span>
    </h5>
</div>

@if($errors->any())
<div class="alert alert-danger py-2 small mb-3">
    <ul class="mb-0 ps-3">
        @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
    </ul>
</div>
@endif

<form method="POST" action="{{ route('admin.companies.services.update', [$company, $service]) }}">
    @csrf
    @method('PUT')
    @include('admin.companies.services._form')
    <div class="d-flex gap-2 mt-2">
        <button type="submit" class="btn btn-primary">
            <i class="bi bi-check-lg me-1"></i>{{ __('admin.btn_save') }}
        </button>
        <a href="{{ route('admin.companies.show', $company) }}" class="btn btn-outline-secondary">{{ __('admin.btn_cancel') }}</a>
    </div>
</form>
@endsection
```

- [ ] **Step 7: Run test to verify it passes**

Run: `php artisan test --filter=CompanyServiceControllerTest`
Expected: PASS (5 tests).

- [ ] **Step 8: Commit**

```bash
git add app/Http/Controllers/Admin/CompanyServiceController.php resources/views/admin/companies/services/ \
        routes/web.php lang/en/admin.php lang/sv/admin.php tests/Feature/Admin/CompanyServiceControllerTest.php
git commit -m "feat: add admin services CRUD"
```

---

### Task 7: Admin Opening Hours (`Admin\CompanyOpeningHourController`, fixed 7-row upsert)

**Files:**
- Create: `app/Http/Controllers/Admin/CompanyOpeningHourController.php`
- Create: `resources/views/admin/companies/opening-hours/edit.blade.php`
- Modify: `routes/web.php`
- Modify: `lang/en/admin.php`, `lang/sv/admin.php`
- Test: `tests/Feature/Admin/CompanyOpeningHourControllerTest.php`

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/Admin/CompanyOpeningHourControllerTest.php`:
```php
<?php

namespace Tests\Feature\Admin;

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyOpeningHourControllerTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create();
    }

    public function test_guest_cannot_access_opening_hours_edit(): void
    {
        $company = Company::factory()->create();

        $this->get(route('admin.companies.opening-hours.edit', $company))->assertRedirect(route('admin.login'));
    }

    public function test_edit_page_shows_all_seven_days_even_when_none_exist_yet(): void
    {
        $company = Company::factory()->create();

        $response = $this->actingAs($this->admin(), 'admin')->get(route('admin.companies.opening-hours.edit', $company));

        $response->assertOk();
        $this->assertCount(7, $company->openingHours()->get());
    }

    public function test_update_upserts_all_seven_days_in_one_request(): void
    {
        $company = Company::factory()->create();

        $days = [];
        for ($i = 0; $i < 7; $i++) {
            $days[$i] = [
                'is_closed'  => $i === 6, // Sunday closed
                'open_time'  => $i === 6 ? null : '09:00',
                'close_time' => $i === 6 ? null : '17:00',
            ];
        }

        $response = $this->actingAs($this->admin(), 'admin')->put(
            route('admin.companies.opening-hours.update', $company),
            ['days' => $days]
        );

        $response->assertRedirect(route('admin.companies.show', $company));

        $this->assertDatabaseHas('company_opening_hours', [
            'company_id'  => $company->id,
            'day_of_week' => 6,
            'is_closed'   => true,
        ]);
        $this->assertDatabaseHas('company_opening_hours', [
            'company_id'  => $company->id,
            'day_of_week' => 0,
            'is_closed'   => false,
        ]);
        $this->assertCount(7, $company->openingHours()->get());
    }

    public function test_update_is_idempotent_and_does_not_create_duplicate_rows(): void
    {
        $company = Company::factory()->create();

        $days = [];
        for ($i = 0; $i < 7; $i++) {
            $days[$i] = ['is_closed' => true, 'open_time' => null, 'close_time' => null];
        }

        $this->actingAs($this->admin(), 'admin')->put(route('admin.companies.opening-hours.update', $company), ['days' => $days]);
        $this->actingAs($this->admin(), 'admin')->put(route('admin.companies.opening-hours.update', $company), ['days' => $days]);

        $this->assertCount(7, $company->openingHours()->get());
    }
}
```

- [ ] **Step 2: Run to verify it fails**

Run: `php artisan test --filter=CompanyOpeningHourControllerTest`
Expected: FAIL.

- [ ] **Step 3: Implement the controller**

Create `app/Http/Controllers/Admin/CompanyOpeningHourController.php`:
```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanyOpeningHour;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CompanyOpeningHourController extends Controller
{
    public function edit(Company $company): View
    {
        $existing = $company->openingHours()->get()->keyBy('day_of_week');

        for ($day = 0; $day < 7; $day++) {
            if (! $existing->has($day)) {
                $existing[$day] = $company->openingHours()->create([
                    'day_of_week' => $day,
                    'is_closed'   => true,
                ]);
            }
        }

        $openingHours = $existing->sortKeys();

        return view('admin.companies.opening-hours.edit', compact('company', 'openingHours'));
    }

    public function update(Request $request, Company $company): RedirectResponse
    {
        $data = $request->validate([
            'days'                    => ['required', 'array', 'size:7'],
            'days.*.is_closed'        => ['nullable', 'boolean'],
            'days.*.open_time'        => ['nullable', 'date_format:H:i'],
            'days.*.close_time'       => ['nullable', 'date_format:H:i', 'after:days.*.open_time'],
        ]);

        foreach ($data['days'] as $dayOfWeek => $day) {
            $isClosed = (bool) ($day['is_closed'] ?? false);

            CompanyOpeningHour::updateOrCreate(
                ['company_id' => $company->id, 'day_of_week' => (int) $dayOfWeek],
                [
                    'is_closed'  => $isClosed,
                    'open_time'  => $isClosed ? null : ($day['open_time'] ?? null),
                    'close_time' => $isClosed ? null : ($day['close_time'] ?? null),
                ]
            );
        }

        return redirect()->route('admin.companies.show', $company)
            ->with('success', __('admin.hours_updated'));
    }
}
```

- [ ] **Step 4: Add routes**

In `routes/web.php`, after the services routes:
```php
        // Company Opening Hours (nested under companies, single edit/update)
        Route::get('/companies/{company}/opening-hours', [CompanyOpeningHourController::class, 'edit'])->name('companies.opening-hours.edit');
        Route::put('/companies/{company}/opening-hours',  [CompanyOpeningHourController::class, 'update'])->name('companies.opening-hours.update');
```
Add import: `use App\Http\Controllers\Admin\CompanyOpeningHourController;`

- [ ] **Step 5: Add translation keys**

`lang/en/admin.php`:
```php
    'hours_updated'      => 'Opening hours updated.',
    'hours_edit_title'   => 'Opening Hours',
    'hours_edit_heading' => 'Opening Hours',
    'hours_day_0'        => 'Monday',
    'hours_day_1'        => 'Tuesday',
    'hours_day_2'        => 'Wednesday',
    'hours_day_3'        => 'Thursday',
    'hours_day_4'        => 'Friday',
    'hours_day_5'        => 'Saturday',
    'hours_day_6'        => 'Sunday',
    'hours_closed'       => 'Closed',
    'hours_open_time'    => 'Opens',
    'hours_close_time'   => 'Closes',
    'section_hours'      => 'Opening Hours',
```
`lang/sv/admin.php`:
```php
    'hours_updated'      => 'Öppettider uppdaterade.',
    'hours_edit_title'   => 'Öppettider',
    'hours_edit_heading' => 'Öppettider',
    'hours_day_0'        => 'Måndag',
    'hours_day_1'        => 'Tisdag',
    'hours_day_2'        => 'Onsdag',
    'hours_day_3'        => 'Torsdag',
    'hours_day_4'        => 'Fredag',
    'hours_day_5'        => 'Lördag',
    'hours_day_6'        => 'Söndag',
    'hours_closed'       => 'Stängt',
    'hours_open_time'    => 'Öppnar',
    'hours_close_time'   => 'Stänger',
    'section_hours'      => 'Öppettider',
```

- [ ] **Step 6: Create the view**

`resources/views/admin/companies/opening-hours/edit.blade.php`:
```blade
@extends('layouts.admin')

@section('title', __('admin.hours_edit_title'))

@section('content')
<div class="mb-3 d-flex align-items-center gap-2">
    <a href="{{ route('admin.companies.show', $company) }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>{{ __('admin.btn_back') }}
    </a>
    <h5 class="mb-0 fw-semibold">
        {{ __('admin.hours_edit_heading') }}
        <span class="text-muted fw-normal small">&mdash; {{ $company->company_name }}</span>
    </h5>
</div>

@if($errors->any())
<div class="alert alert-danger py-2 small mb-3">
    <ul class="mb-0 ps-3">
        @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
    </ul>
</div>
@endif

<form method="POST" action="{{ route('admin.companies.opening-hours.update', $company) }}">
    @csrf
    @method('PUT')
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold">
            <i class="bi bi-clock me-2 text-primary"></i>{{ __('admin.section_hours') }}
        </div>
        <div class="card-body">
            @foreach($openingHours as $day => $hour)
            <div class="row g-3 align-items-center @if(!$loop->last) border-bottom pb-3 mb-3 @endif">
                <div class="col-md-3 fw-medium">{{ __('admin.hours_day_' . $day) }}</div>
                <div class="col-md-2">
                    <div class="form-check form-switch">
                        <input class="form-check-input day-closed-toggle" type="checkbox"
                               id="closed-{{ $day }}"
                               name="days[{{ $day }}][is_closed]" value="1"
                               data-day="{{ $day }}"
                               @checked(old("days.$day.is_closed", $hour->is_closed))>
                        <label class="form-check-label small" for="closed-{{ $day }}">{{ __('admin.hours_closed') }}</label>
                    </div>
                </div>
                <div class="col-md-3">
                    <label class="form-label small text-muted mb-1">{{ __('admin.hours_open_time') }}</label>
                    <input type="time" name="days[{{ $day }}][open_time]" id="open-{{ $day }}"
                           class="form-control form-control-sm"
                           value="{{ old("days.$day.open_time", $hour->open_time ? substr($hour->open_time, 0, 5) : '') }}"
                           @disabled(old("days.$day.is_closed", $hour->is_closed))>
                </div>
                <div class="col-md-3">
                    <label class="form-label small text-muted mb-1">{{ __('admin.hours_close_time') }}</label>
                    <input type="time" name="days[{{ $day }}][close_time]" id="close-{{ $day }}"
                           class="form-control form-control-sm"
                           value="{{ old("days.$day.close_time", $hour->close_time ? substr($hour->close_time, 0, 5) : '') }}"
                           @disabled(old("days.$day.is_closed", $hour->is_closed))>
                </div>
            </div>
            @endforeach
        </div>
    </div>
    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">
            <i class="bi bi-check-lg me-1"></i>{{ __('admin.btn_save') }}
        </button>
        <a href="{{ route('admin.companies.show', $company) }}" class="btn btn-outline-secondary">{{ __('admin.btn_cancel') }}</a>
    </div>
</form>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.day-closed-toggle').forEach(function (toggle) {
    toggle.addEventListener('change', function () {
        var day = this.dataset.day;
        var disabled = this.checked;
        document.getElementById('open-' + day).disabled = disabled;
        document.getElementById('close-' + day).disabled = disabled;
    });
});
</script>
@endpush
```

- [ ] **Step 7: Run test to verify it passes**

Run: `php artisan test --filter=CompanyOpeningHourControllerTest`
Expected: PASS (4 tests).

- [ ] **Step 8: Commit**

```bash
git add app/Http/Controllers/Admin/CompanyOpeningHourController.php resources/views/admin/companies/opening-hours/ \
        routes/web.php lang/en/admin.php lang/sv/admin.php tests/Feature/Admin/CompanyOpeningHourControllerTest.php
git commit -m "feat: add admin opening hours editor (fixed 7-day upsert)"
```

---

### Task 8: Admin Socials (`Admin\CompanySocialController`, fixed 4-row upsert)

**Files:**
- Create: `app/Http/Controllers/Admin/CompanySocialController.php`
- Create: `resources/views/admin/companies/socials/edit.blade.php`
- Modify: `routes/web.php`
- Modify: `lang/en/admin.php`, `lang/sv/admin.php`
- Test: `tests/Feature/Admin/CompanySocialControllerTest.php`

Same shape as Task 7, applied to the 4 fixed social platforms.

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/Admin/CompanySocialControllerTest.php`:
```php
<?php

namespace Tests\Feature\Admin;

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanySocialControllerTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create();
    }

    public function test_guest_cannot_access_socials_edit(): void
    {
        $company = Company::factory()->create();

        $this->get(route('admin.companies.socials.edit', $company))->assertRedirect(route('admin.login'));
    }

    public function test_edit_page_shows_all_four_platforms_even_when_none_exist_yet(): void
    {
        $company = Company::factory()->create();

        $response = $this->actingAs($this->admin(), 'admin')->get(route('admin.companies.socials.edit', $company));

        $response->assertOk();
        $this->assertCount(4, $company->socials()->get());
    }

    public function test_update_upserts_all_four_platforms_in_one_request(): void
    {
        $company = Company::factory()->create();

        $response = $this->actingAs($this->admin(), 'admin')->put(
            route('admin.companies.socials.update', $company),
            ['urls' => [
                'facebook'  => 'https://facebook.com/test',
                'instagram' => 'https://instagram.com/test',
                'linkedin'  => '',
                'google'    => '',
            ]]
        );

        $response->assertRedirect(route('admin.companies.show', $company));

        $this->assertDatabaseHas('company_socials', [
            'company_id' => $company->id,
            'platform'   => 'facebook',
            'url'        => 'https://facebook.com/test',
        ]);
        $this->assertCount(4, $company->socials()->get());
    }

    public function test_update_is_idempotent_and_does_not_create_duplicate_rows(): void
    {
        $company = Company::factory()->create();

        $urls = ['facebook' => '', 'instagram' => '', 'linkedin' => '', 'google' => ''];

        $this->actingAs($this->admin(), 'admin')->put(route('admin.companies.socials.update', $company), ['urls' => $urls]);
        $this->actingAs($this->admin(), 'admin')->put(route('admin.companies.socials.update', $company), ['urls' => $urls]);

        $this->assertCount(4, $company->socials()->get());
    }
}
```

- [ ] **Step 2: Run to verify it fails**

Run: `php artisan test --filter=CompanySocialControllerTest`
Expected: FAIL.

- [ ] **Step 3: Implement the controller**

Create `app/Http/Controllers/Admin/CompanySocialController.php`:
```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\CompanySocial;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CompanySocialController extends Controller
{
    private const PLATFORMS = ['facebook', 'instagram', 'linkedin', 'google'];

    public function edit(Company $company): View
    {
        $existing = $company->socials()->get()->keyBy('platform');

        foreach (self::PLATFORMS as $platform) {
            if (! $existing->has($platform)) {
                $existing[$platform] = $company->socials()->create(['platform' => $platform]);
            }
        }

        $socials = self::PLATFORMS;
        $existingSocials = $existing;

        return view('admin.companies.socials.edit', compact('company', 'socials', 'existingSocials'));
    }

    public function update(Request $request, Company $company): RedirectResponse
    {
        $data = $request->validate([
            'urls'              => ['required', 'array'],
            'urls.facebook'     => ['nullable', 'string', 'max:500'],
            'urls.instagram'    => ['nullable', 'string', 'max:500'],
            'urls.linkedin'     => ['nullable', 'string', 'max:500'],
            'urls.google'       => ['nullable', 'string', 'max:500'],
        ]);

        foreach (self::PLATFORMS as $platform) {
            CompanySocial::updateOrCreate(
                ['company_id' => $company->id, 'platform' => $platform],
                ['url' => $data['urls'][$platform] ?: null]
            );
        }

        return redirect()->route('admin.companies.show', $company)
            ->with('success', __('admin.socials_updated'));
    }
}
```

- [ ] **Step 4: Add routes**

In `routes/web.php`, after the opening-hours routes:
```php
        // Company Socials (nested under companies, single edit/update)
        Route::get('/companies/{company}/socials', [CompanySocialController::class, 'edit'])->name('companies.socials.edit');
        Route::put('/companies/{company}/socials',  [CompanySocialController::class, 'update'])->name('companies.socials.update');
```
Add import: `use App\Http\Controllers\Admin\CompanySocialController;`

- [ ] **Step 5: Add translation keys**

`lang/en/admin.php`:
```php
    'socials_updated'    => 'Social links updated.',
    'socials_edit_title' => 'Social Links',
    'socials_edit_heading' => 'Social Links',
    'socials_platform_facebook'  => 'Facebook',
    'socials_platform_instagram' => 'Instagram',
    'socials_platform_linkedin'  => 'LinkedIn',
    'socials_platform_google'    => 'Google',
    'section_socials'    => 'Social Links',
```
`lang/sv/admin.php`:
```php
    'socials_updated'    => 'Sociala länkar uppdaterade.',
    'socials_edit_title' => 'Sociala länkar',
    'socials_edit_heading' => 'Sociala länkar',
    'socials_platform_facebook'  => 'Facebook',
    'socials_platform_instagram' => 'Instagram',
    'socials_platform_linkedin'  => 'LinkedIn',
    'socials_platform_google'    => 'Google',
    'section_socials'    => 'Sociala länkar',
```

- [ ] **Step 6: Create the view**

`resources/views/admin/companies/socials/edit.blade.php`:
```blade
@extends('layouts.admin')

@section('title', __('admin.socials_edit_title'))

@section('content')
<div class="mb-3 d-flex align-items-center gap-2">
    <a href="{{ route('admin.companies.show', $company) }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>{{ __('admin.btn_back') }}
    </a>
    <h5 class="mb-0 fw-semibold">
        {{ __('admin.socials_edit_heading') }}
        <span class="text-muted fw-normal small">&mdash; {{ $company->company_name }}</span>
    </h5>
</div>

@if($errors->any())
<div class="alert alert-danger py-2 small mb-3">
    <ul class="mb-0 ps-3">
        @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
    </ul>
</div>
@endif

<form method="POST" action="{{ route('admin.companies.socials.update', $company) }}">
    @csrf
    @method('PUT')
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-semibold">
            <i class="bi bi-share me-2 text-primary"></i>{{ __('admin.section_socials') }}
        </div>
        <div class="card-body">
            @php
                $icons = ['facebook' => 'bi-facebook', 'instagram' => 'bi-instagram', 'linkedin' => 'bi-linkedin', 'google' => 'bi-google'];
            @endphp
            @foreach($socials as $platform)
            <div class="row g-3 align-items-center mb-2">
                <div class="col-md-2">
                    <i class="bi {{ $icons[$platform] }} me-1"></i>{{ __('admin.socials_platform_' . $platform) }}
                </div>
                <div class="col-md-10">
                    <input type="url" name="urls[{{ $platform }}]" class="form-control"
                           placeholder="https://{{ $platform }}.com/…"
                           value="{{ old("urls.$platform", $existingSocials[$platform]->url ?? '') }}">
                </div>
            </div>
            @endforeach
        </div>
    </div>
    <div class="d-flex gap-2">
        <button type="submit" class="btn btn-primary">
            <i class="bi bi-check-lg me-1"></i>{{ __('admin.btn_save') }}
        </button>
        <a href="{{ route('admin.companies.show', $company) }}" class="btn btn-outline-secondary">{{ __('admin.btn_cancel') }}</a>
    </div>
</form>
@endsection
```

- [ ] **Step 7: Run test to verify it passes**

Run: `php artisan test --filter=CompanySocialControllerTest`
Expected: PASS (4 tests).

- [ ] **Step 8: Commit**

```bash
git add app/Http/Controllers/Admin/CompanySocialController.php resources/views/admin/companies/socials/ \
        routes/web.php lang/en/admin.php lang/sv/admin.php tests/Feature/Admin/CompanySocialControllerTest.php
git commit -m "feat: add admin social links editor (fixed 4-platform upsert)"
```

---

### Task 9: Admin Review Moderation (`Admin\ReviewController`, top-level)

**Files:**
- Create: `app/Http/Controllers/Admin/ReviewController.php`
- Create: `resources/views/admin/reviews/index.blade.php`
- Modify: `routes/web.php`
- Modify: `lang/en/admin.php`, `lang/sv/admin.php`
- Test: `tests/Feature/Admin/ReviewControllerTest.php`

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/Admin/ReviewControllerTest.php`:
```php
<?php

namespace Tests\Feature\Admin;

use App\Models\Company;
use App\Models\CompanyReview;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewControllerTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create();
    }

    public function test_guest_cannot_access_review_moderation(): void
    {
        $this->get(route('admin.reviews.index'))->assertRedirect(route('admin.login'));
    }

    public function test_index_lists_pending_reviews_by_default(): void
    {
        $company = Company::factory()->create();
        $pending = CompanyReview::factory()->create(['company_id' => $company->id, 'author_name' => 'Pending Person']);
        CompanyReview::factory()->approved()->create(['company_id' => $company->id, 'author_name' => 'Approved Person']);

        $response = $this->actingAs($this->admin(), 'admin')->get(route('admin.reviews.index'));

        $response->assertOk();
        $response->assertSee('Pending Person');
        $response->assertDontSee('Approved Person');
    }

    public function test_index_can_filter_to_approved_reviews(): void
    {
        $company = Company::factory()->create();
        CompanyReview::factory()->create(['company_id' => $company->id, 'author_name' => 'Pending Person']);
        CompanyReview::factory()->approved()->create(['company_id' => $company->id, 'author_name' => 'Approved Person']);

        $response = $this->actingAs($this->admin(), 'admin')->get(route('admin.reviews.index', ['filter' => 'approved']));

        $response->assertOk();
        $response->assertSee('Approved Person');
        $response->assertDontSee('Pending Person');
    }

    public function test_admin_can_approve_a_review(): void
    {
        $company = Company::factory()->create();
        $review = CompanyReview::factory()->create(['company_id' => $company->id]);

        $response = $this->actingAs($this->admin(), 'admin')->patch(route('admin.reviews.approve', $review));

        $response->assertRedirect();
        $this->assertDatabaseHas('company_reviews', ['id' => $review->id, 'is_approved' => true]);
    }

    public function test_admin_can_delete_a_review(): void
    {
        $company = Company::factory()->create();
        $review = CompanyReview::factory()->create(['company_id' => $company->id]);

        $response = $this->actingAs($this->admin(), 'admin')->delete(route('admin.reviews.destroy', $review));

        $response->assertRedirect();
        $this->assertDatabaseMissing('company_reviews', ['id' => $review->id]);
    }
}
```

- [ ] **Step 2: Run to verify it fails**

Run: `php artisan test --filter=ReviewControllerTest`
Expected: FAIL.

- [ ] **Step 3: Implement the controller**

Create `app/Http/Controllers/Admin/ReviewController.php`:
```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CompanyReview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->input('filter', 'pending');

        $reviews = CompanyReview::with('company')
            ->when($filter === 'approved', fn ($q) => $q->where('is_approved', true))
            ->when($filter === 'pending', fn ($q) => $q->where('is_approved', false))
            ->latest()
            ->paginate(30)
            ->withQueryString();

        return view('admin.reviews.index', compact('reviews', 'filter'));
    }

    public function approve(CompanyReview $review): RedirectResponse
    {
        $review->update(['is_approved' => true]);

        return back()->with('success', __('admin.review_approved'));
    }

    public function destroy(CompanyReview $review): RedirectResponse
    {
        $review->delete();

        return back()->with('success', __('admin.review_deleted'));
    }
}
```

- [ ] **Step 4: Add routes**

In `routes/web.php`, after the socials routes (still inside the protected admin group, but NOT nested under `/companies/{company}`):
```php
        // Reviews moderation (top-level, spans all companies)
        Route::get('/reviews',            [ReviewController::class, 'index'])->name('reviews.index');
        Route::patch('/reviews/{review}/approve', [ReviewController::class, 'approve'])->name('reviews.approve');
        Route::delete('/reviews/{review}',        [ReviewController::class, 'destroy'])->name('reviews.destroy');
```
Add import: `use App\Http\Controllers\Admin\ReviewController;`

- [ ] **Step 5: Add translation keys**

`lang/en/admin.php`:
```php
    'reviews_title'      => 'Reviews',
    'review_approved'    => 'Review approved.',
    'review_deleted'     => 'Review deleted.',
    'reviews_filter_pending'  => 'Pending',
    'reviews_filter_approved' => 'Approved',
    'reviews_col_company' => 'Company',
    'reviews_col_author'  => 'Author',
    'reviews_col_rating'  => 'Rating',
    'reviews_col_comment' => 'Comment',
    'reviews_col_date'    => 'Date',
    'reviews_empty'       => 'No reviews found.',
    'reviews_approve_btn' => 'Approve',
    'reviews_confirm_delete' => 'Delete this review?',
```
`lang/sv/admin.php`:
```php
    'reviews_title'      => 'Recensioner',
    'review_approved'    => 'Recension godkänd.',
    'review_deleted'     => 'Recension borttagen.',
    'reviews_filter_pending'  => 'Väntande',
    'reviews_filter_approved' => 'Godkända',
    'reviews_col_company' => 'Företag',
    'reviews_col_author'  => 'Skribent',
    'reviews_col_rating'  => 'Betyg',
    'reviews_col_comment' => 'Kommentar',
    'reviews_col_date'    => 'Datum',
    'reviews_empty'       => 'Inga recensioner hittades.',
    'reviews_approve_btn' => 'Godkänn',
    'reviews_confirm_delete' => 'Ta bort denna recension?',
```

- [ ] **Step 6: Create the view**

`resources/views/admin/reviews/index.blade.php`:
```blade
@extends('layouts.admin')

@section('title', __('admin.reviews_title'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="fw-bold mb-0">{{ __('admin.reviews_title') }}</h5>
    <div class="btn-group btn-group-sm">
        <a href="{{ route('admin.reviews.index', ['filter' => 'pending']) }}"
           class="btn btn-outline-primary @if($filter === 'pending') active @endif">{{ __('admin.reviews_filter_pending') }}</a>
        <a href="{{ route('admin.reviews.index', ['filter' => 'approved']) }}"
           class="btn btn-outline-primary @if($filter === 'approved') active @endif">{{ __('admin.reviews_filter_approved') }}</a>
    </div>
</div>

<div class="card border-0 shadow-sm">
    @if($reviews->count())
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>{{ __('admin.reviews_col_company') }}</th>
                    <th>{{ __('admin.reviews_col_author') }}</th>
                    <th>{{ __('admin.reviews_col_rating') }}</th>
                    <th>{{ __('admin.reviews_col_comment') }}</th>
                    <th>{{ __('admin.reviews_col_date') }}</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach($reviews as $review)
                <tr>
                    <td>{{ $review->company->company_name }}</td>
                    <td>{{ $review->author_name }}</td>
                    <td>{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</td>
                    <td class="text-truncate" style="max-width:300px;">{{ $review->comment }}</td>
                    <td class="small text-muted">{{ $review->created_at->format('Y-m-d') }}</td>
                    <td class="text-end text-nowrap">
                        @if(!$review->is_approved)
                        <form method="POST" action="{{ route('admin.reviews.approve', $review) }}" class="d-inline">
                            @csrf @method('PATCH')
                            <button type="submit" class="btn btn-sm btn-outline-success py-0 px-2">
                                <i class="bi bi-check-lg"></i> {{ __('admin.reviews_approve_btn') }}
                            </button>
                        </form>
                        @endif
                        <form method="POST" action="{{ route('admin.reviews.destroy', $review) }}" class="d-inline"
                              data-confirm="{{ __('admin.reviews_confirm_delete') }}">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2">
                                <i class="bi bi-trash"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white">{{ $reviews->links() }}</div>
    @else
    <div class="card-body text-muted text-center py-5">
        <i class="bi bi-chat-square-text fs-3 d-block mb-2 opacity-25"></i>
        {{ __('admin.reviews_empty') }}
    </div>
    @endif
</div>
@endsection
```

- [ ] **Step 7: Run test to verify it passes**

Run: `php artisan test --filter=ReviewControllerTest`
Expected: PASS (5 tests).

- [ ] **Step 8: Commit**

```bash
git add app/Http/Controllers/Admin/ReviewController.php resources/views/admin/reviews/ \
        routes/web.php lang/en/admin.php lang/sv/admin.php tests/Feature/Admin/ReviewControllerTest.php
git commit -m "feat: add admin review moderation queue"
```

---

### Task 10: Public Review Submission

**Files:**
- Create: `app/Http/Controllers/ReviewController.php` (public namespace)
- Modify: `resources/views/companies/show.blade.php`
- Modify: `routes/web.php`
- Test: `tests/Feature/PublicReviewSubmissionTest.php`

**Correction vs. spec:** there is no existing "Skriv ett omdöme" button in the current `companies/show.blade.php` — this task adds a brand-new review section, not a replacement.

- [ ] **Step 1: Write the failing test**

Create `tests/Feature/PublicReviewSubmissionTest.php`:
```php
<?php

namespace Tests\Feature;

use App\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicReviewSubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitor_can_submit_a_review(): void
    {
        $company = Company::factory()->create();

        $response = $this->post(route('companies.reviews.store', $company->slug), [
            'author_name' => 'Anna Svensson',
            'rating'      => 5,
            'comment'     => 'Mycket bra service!',
        ]);

        $response->assertRedirect(route('companies.show', $company->slug));
        $this->assertDatabaseHas('company_reviews', [
            'company_id'  => $company->id,
            'author_name' => 'Anna Svensson',
            'is_approved' => false,
        ]);
    }

    public function test_submitted_review_is_not_approved_and_not_publicly_visible(): void
    {
        $company = Company::factory()->create();

        $this->post(route('companies.reviews.store', $company->slug), [
            'author_name' => 'Anna Svensson',
            'rating'      => 5,
            'comment'     => 'Mycket bra service!',
        ]);

        $company->refresh();

        $this->assertCount(0, $company->approvedReviews);
        $this->assertCount(1, $company->reviews);
    }

    public function test_review_requires_a_rating_between_1_and_5(): void
    {
        $company = Company::factory()->create();

        $response = $this->post(route('companies.reviews.store', $company->slug), [
            'author_name' => 'Anna Svensson',
            'rating'      => 6,
            'comment'     => 'Test',
        ]);

        $response->assertSessionHasErrors('rating');
    }

    public function test_review_requires_author_name_and_comment(): void
    {
        $company = Company::factory()->create();

        $response = $this->post(route('companies.reviews.store', $company->slug), []);

        $response->assertSessionHasErrors(['author_name', 'rating', 'comment']);
    }
}
```

- [ ] **Step 2: Run to verify it fails**

Run: `php artisan test --filter=PublicReviewSubmissionTest`
Expected: FAIL.

- [ ] **Step 3: Implement the controller**

Create `app/Http/Controllers/ReviewController.php`:
```php
<?php

namespace App\Http\Controllers;

use App\Models\Company;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(Request $request, string $slug): RedirectResponse
    {
        $company = Company::active()->where('slug', $slug)->firstOrFail();

        $data = $request->validate([
            'author_name' => ['required', 'string', 'max:255'],
            'rating'      => ['required', 'integer', 'min:1', 'max:5'],
            'comment'     => ['required', 'string', 'max:2000'],
        ]);

        $company->reviews()->create([
            'author_name' => $data['author_name'],
            'rating'      => $data['rating'],
            'comment'     => $data['comment'],
            'is_approved' => false,
        ]);

        return redirect()->route('companies.show', $company->slug)
            ->with('success', 'Tack! Din recension väntar på godkännande.');
    }
}
```

- [ ] **Step 4: Add the route**

In `routes/web.php`, in the public routes section (near `companies.show`), add:
```php
Route::post('/foretag/{slug}/reviews', [ReviewController::class, 'store'])
    ->name('companies.reviews.store')
    ->middleware('throttle:5,1');
```
Add import: `use App\Http\Controllers\ReviewController;` (this is the PUBLIC controller — note the namespace differs from Task 9's `Admin\ReviewController`; make sure the import and the `use` statement in `routes/web.php` reference the correct one, aliasing if there's a name clash, e.g. `use App\Http\Controllers\Admin\ReviewController as AdminReviewController;` for Task 9's controller, and `use App\Http\Controllers\ReviewController;` for this one).

- [ ] **Step 5: Add the view section**

In `resources/views/companies/show.blade.php`, read the full current file first to find a sensible insertion point (near where "Omdömen" / reviews would conceptually belong — likely near the bottom, before the closing of the main content section). Add:
```blade
{{-- ── Reviews ──────────────────────────────────────────────────────── --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-semibold">
        <i class="bi bi-star-half me-2 text-warning"></i>Omdömen
        @if($company->reviews_count)
        <span class="badge bg-warning text-dark ms-1">{{ $company->average_rating }} ({{ $company->reviews_count }})</span>
        @endif
    </div>
    <div class="card-body">
        @forelse($company->approvedReviews as $review)
        <div class="mb-3 pb-3 @if(!$loop->last) border-bottom @endif">
            <div class="d-flex justify-content-between">
                <strong>{{ $review->author_name }}</strong>
                <span class="text-warning">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</span>
            </div>
            <p class="mb-0 small text-muted">{{ $review->comment }}</p>
        </div>
        @empty
        <p class="text-muted small mb-3">Det finns inga omdömen ännu. Bli först med att lämna ett omdöme!</p>
        @endforelse

        <hr>

        @if(session('success'))
        <div class="alert alert-success py-2 small">{{ session('success') }}</div>
        @endif

        <form method="POST" action="{{ route('companies.reviews.store', $company->slug) }}">
            @csrf
            <div class="row g-2">
                <div class="col-md-6">
                    <input type="text" name="author_name" class="form-control form-control-sm @error('author_name') is-invalid @enderror"
                           placeholder="Ditt namn" value="{{ old('author_name') }}">
                    @error('author_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3">
                    <select name="rating" class="form-select form-select-sm @error('rating') is-invalid @enderror">
                        @for($i = 5; $i >= 1; $i--)
                        <option value="{{ $i }}" @selected(old('rating') == $i)>{{ str_repeat('★', $i) }}</option>
                        @endfor
                    </select>
                    @error('rating')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <textarea name="comment" rows="2" class="form-control form-control-sm @error('comment') is-invalid @enderror"
                              placeholder="Skriv ditt omdöme…">{{ old('comment') }}</textarea>
                    @error('comment')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-sm btn-primary">Skicka omdöme</button>
                </div>
            </div>
        </form>
    </div>
</div>
```
Also add `->with(['financials', 'images', 'approvedReviews'])` to the eager-load list in `CompanyController@show` (`app/Http/Controllers/CompanyController.php`) so `approvedReviews` doesn't N+1 on the show page — read the current method first and adjust its `with([...])` array.

- [ ] **Step 6: Run test to verify it passes**

Run: `php artisan test --filter=PublicReviewSubmissionTest`
Expected: PASS (4 tests).

- [ ] **Step 7: Run the full suite**

Run: `php artisan test`
Expected: all pass except the known pre-existing unrelated `ExampleTest` failure.

- [ ] **Step 8: Commit**

```bash
git add app/Http/Controllers/ReviewController.php resources/views/companies/show.blade.php \
        app/Http/Controllers/CompanyController.php routes/web.php tests/Feature/PublicReviewSubmissionTest.php
git commit -m "feat: add public review submission form"
```

---

### Task 11: Wire new sections into the admin company show page

**Files:**
- Modify: `resources/views/admin/companies/show.blade.php`
- Test: `tests/Feature/Admin/CompanyShowPageContentSectionsTest.php`

**Files:**
- [ ] **Step 1: Write the failing test**

Create `tests/Feature/Admin/CompanyShowPageContentSectionsTest.php`:
```php
<?php

namespace Tests\Feature\Admin;

use App\Models\Company;
use App\Models\CompanyFaq;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyShowPageContentSectionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_show_page_lists_faqs_and_links_to_the_other_new_sections(): void
    {
        $company = Company::factory()->create();
        CompanyFaq::factory()->create(['company_id' => $company->id, 'question' => 'Är ni certifierade?']);

        $response = $this->actingAs(User::factory()->create(), 'admin')->get(route('admin.companies.show', $company));

        $response->assertOk();
        $response->assertSee('Är ni certifierade?');
        $response->assertSee(route('admin.companies.opening-hours.edit', $company));
        $response->assertSee(route('admin.companies.socials.edit', $company));
        $response->assertSee(route('admin.companies.faqs.create', $company));
        $response->assertSee(route('admin.companies.certifications.create', $company));
        $response->assertSee(route('admin.companies.services.create', $company));
    }
}
```

- [ ] **Step 2: Run to verify it fails**

Run: `php artisan test --filter=CompanyShowPageContentSectionsTest`
Expected: FAIL — the show page doesn't reference any of these routes yet.

- [ ] **Step 3: Update the show page**

Read the full current `resources/views/admin/companies/show.blade.php` (shown in full in this plan's research phase — the file has a `col-lg-8` left column with Details/Description/Financials cards, and a `col-lg-4` right column with Logo/Gallery cards). Add new cards, following the exact same visual pattern as the existing Financials card (header with icon + count badge + "add" button, table or empty-state body):

In the **left column** (`col-lg-8`), after the Financials card and before the closing `</div>` of that column, add four new cards (FAQ, Certifications, Services, and a compact Opening-Hours/Socials summary card) — for example, the FAQ card:
```blade
{{-- FAQ --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-semibold d-flex justify-content-between align-items-center">
        <span><i class="bi bi-question-circle me-2 text-primary"></i>{{ __('admin.section_faqs') }}
            <span class="badge bg-secondary ms-1">{{ $company->faqs->count() }}</span>
        </span>
        <a href="{{ route('admin.companies.faqs.create', $company) }}" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-plus-lg me-1"></i>{{ __('admin.faq_add_btn') }}
        </a>
    </div>
    @if($company->faqs->count())
    <ul class="list-group list-group-flush">
        @foreach($company->faqs as $faq)
        <li class="list-group-item d-flex justify-content-between align-items-start">
            <div>
                <div class="fw-medium">{{ $faq->question }}</div>
                <div class="small text-muted">{{ Str::limit($faq->answer, 80) }}</div>
            </div>
            <div class="text-nowrap ms-2">
                <a href="{{ route('admin.companies.faqs.edit', [$company, $faq]) }}" class="btn btn-sm btn-outline-secondary py-0 px-1">
                    <i class="bi bi-pencil"></i>
                </a>
                <form method="POST" action="{{ route('admin.companies.faqs.destroy', [$company, $faq]) }}" class="d-inline"
                      data-confirm="{{ __('admin.faq_confirm_delete') }}">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-1"><i class="bi bi-trash"></i></button>
                </form>
            </div>
        </li>
        @endforeach
    </ul>
    @else
    <div class="card-body text-muted text-center py-3 small">{{ __('admin.faq_empty') }}</div>
    @endif
</div>
```
Repeat the identical structure for Certifications (`$company->certifications`, `admin.companies.certifications.*` routes, `admin.cert_*` translation keys, showing `title`/`icon`) and Services (`$company->services`, `admin.companies.services.*` routes, `admin.service_*` keys, showing `title`/`description`).

In the **right column** (`col-lg-4`), after the Gallery card, add two compact link cards:
```blade
{{-- Opening Hours --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-semibold">{{ __('admin.section_hours') }}</div>
    <div class="card-footer bg-white">
        <a href="{{ route('admin.companies.opening-hours.edit', $company) }}" class="btn btn-sm btn-outline-primary w-100">
            <i class="bi bi-clock me-1"></i>{{ __('admin.hours_edit_title') }}
        </a>
    </div>
</div>

{{-- Socials --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-semibold">{{ __('admin.section_socials') }}</div>
    <div class="card-footer bg-white">
        <a href="{{ route('admin.companies.socials.edit', $company) }}" class="btn btn-sm btn-outline-primary w-100">
            <i class="bi bi-share me-1"></i>{{ __('admin.socials_edit_title') }}
        </a>
    </div>
</div>
```

- [ ] **Step 4: Run test to verify it passes**

Run: `php artisan test --filter=CompanyShowPageContentSectionsTest`
Expected: PASS.

- [ ] **Step 5: Run the full suite**

Run: `php artisan test`
Expected: all pass except the known pre-existing unrelated `ExampleTest` failure.

- [ ] **Step 6: Commit**

```bash
git add resources/views/admin/companies/show.blade.php tests/Feature/Admin/CompanyShowPageContentSectionsTest.php
git commit -m "feat: surface faqs, certifications, services, opening hours, and socials on the admin company show page"
```

---

### Task 12: Final verification

- [ ] **Step 1: Run the entire automated suite**

Run: `php artisan test`
Expected: all tests pass except the known pre-existing, unrelated `Tests\Feature\ExampleTest` failure.

- [ ] **Step 2: Manual smoke check**

Log into the admin panel against a real (or locally seeded) company and click through: add/edit/delete a FAQ, a certification, a service; edit opening hours (verify the closed/open-time toggle JS behaves); edit socials; submit a public review from the company's public show page and confirm it appears in `/admin/reviews` under "Pending," then approve it and confirm it now appears on the public page.

- [ ] **Step 3: Note remaining follow-up (out of scope for this plan)**

Rendering these six content types attractively (icons, layout, hero placement) on the **Premium Profile** template is sub-project 3's job, not this plan's. This plan only guarantees the data exists and is manageable — the public review section added in Task 10 is intentionally plain (matches the free-profile aesthetic level), not the polished Premium design from the reference image.
