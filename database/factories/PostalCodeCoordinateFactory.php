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
