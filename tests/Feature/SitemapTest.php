<?php

namespace Tests\Feature;

use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SitemapTest extends TestCase
{
    use RefreshDatabase;

    public function test_sitemap_lists_the_homepage_and_published_pages_only(): void
    {
        Page::factory()->create(['slug' => 'om-oss', 'is_published' => true]);
        Page::factory()->create(['slug' => 'draft-page', 'is_published' => false]);

        $response = $this->get('/sitemap.xml');

        $response->assertOk();
        $this->assertStringContainsString('xml', $response->headers->get('Content-Type'));
        $response->assertSee(route('companies.index'), false);
        $response->assertSee(route('pages.show', 'om-oss'), false);
        $response->assertDontSee(route('pages.show', 'draft-page'), false);
    }
}
