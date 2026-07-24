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
