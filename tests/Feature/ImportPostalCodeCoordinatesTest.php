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

    public function test_it_skips_lines_with_out_of_range_coordinates(): void
    {
        $path = sys_get_temp_dir() . '/se_postal_codes_test_invalid.txt';
        file_put_contents($path, implode("\n", [
            "SE\t72212\tVästerås\tVästmanland\t19\t\t\t\t\t59.6099\t16.5448\t4",
            "SE\t72212\tVästerås Centrum\tVästmanland\t19\t\t\t\t\t59.6101\t16.5450\t4",
            "SE\t11122\tStockholm\tStockholm\t01\t\t\t\t\t59.3293\t18.0686\t4",
            "SE\t99999\tBad Row\tUnknown\t00\t\t\t\t\t4.0\t16.5448\t4",
        ]));

        $this->artisan('postal-codes:import', ['path' => $path])
            ->assertExitCode(0);

        $this->assertDatabaseCount('postal_code_coordinates', 2);
        $this->assertDatabaseMissing('postal_code_coordinates', ['postal_code' => '99999']);

        $vasteras = PostalCodeCoordinate::where('postal_code', '72212')->first();
        $this->assertEqualsWithDelta(59.61, (float) $vasteras->latitude, 0.001);

        unlink($path);
    }
}
