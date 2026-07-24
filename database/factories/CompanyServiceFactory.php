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
