<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Page>
 */
class PageFactory extends Factory
{
    public function definition(): array
    {
        $title = fake()->sentence(3);

        return [
            'title'         => rtrim($title, '.'),
            'slug'          => Str::slug($title) . '-' . fake()->unique()->numerify('##########'),
            'content'       => '<p>' . fake()->paragraph() . '</p>',
            'excerpt'       => fake()->sentence(),
            'location'      => 'footer',
            'sort_order'    => 0,
            'is_published'  => true,
            'published_at'  => now(),
        ];
    }
}
