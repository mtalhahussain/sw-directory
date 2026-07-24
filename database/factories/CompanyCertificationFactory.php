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
