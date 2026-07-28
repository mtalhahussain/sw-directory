<?php

namespace Tests\Feature;

use App\Models\Page;
use Database\Seeders\PageSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_for_foretag_and_om_oss_pages(): void
    {
        $this->seed(PageSeeder::class);

        $this->assertDatabaseHas('pages', ['slug' => 'for-foretag', 'is_published' => true]);
        $this->assertDatabaseHas('pages', ['slug' => 'om-oss', 'is_published' => true]);
    }

    public function test_seeded_pages_render_via_the_pages_show_route(): void
    {
        $this->seed(PageSeeder::class);

        $response = $this->get(route('pages.show', 'for-foretag'));

        $response->assertOk();
        $response->assertSee('För företag');
    }

    public function test_running_the_seeder_twice_does_not_duplicate_rows(): void
    {
        $this->seed(PageSeeder::class);
        $this->seed(PageSeeder::class);

        $this->assertEquals(1, Page::where('slug', 'for-foretag')->count());
        $this->assertEquals(1, Page::where('slug', 'om-oss')->count());
    }
}
