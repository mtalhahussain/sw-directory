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
