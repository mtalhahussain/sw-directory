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
