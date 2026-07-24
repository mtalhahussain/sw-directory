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
