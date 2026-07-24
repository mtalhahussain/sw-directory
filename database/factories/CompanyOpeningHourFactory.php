<?php

namespace Database\Factories;

use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\CompanyOpeningHour>
 */
class CompanyOpeningHourFactory extends Factory
{
    public function definition(): array
    {
        return [
            'company_id'  => Company::factory(),
            'day_of_week' => fake()->numberBetween(0, 6),
            'open_time'   => '09:00:00',
            'close_time'  => '17:00:00',
            'is_closed'   => false,
        ];
    }

    public function closed(): static
    {
        return $this->state(fn () => [
            'open_time'  => null,
            'close_time' => null,
            'is_closed'  => true,
        ]);
    }
}
