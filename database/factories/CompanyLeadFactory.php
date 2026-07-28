<?php

namespace Database\Factories;

use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\CompanyLead>
 */
class CompanyLeadFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'name'       => fake()->name(),
            'contact'    => fake()->boolean() ? fake()->phoneNumber() : fake()->safeEmail(),
            'message'    => fake()->paragraph(),
        ];
    }
}
