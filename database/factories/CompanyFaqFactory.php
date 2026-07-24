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
