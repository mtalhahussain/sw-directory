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
