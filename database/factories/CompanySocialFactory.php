<?php

namespace Database\Factories;

use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\CompanySocial>
 */
class CompanySocialFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'platform'   => fake()->randomElement(['facebook', 'instagram', 'linkedin', 'google']),
            'url'        => fake()->url(),
        ];
    }
}
