<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NavbarLinksTest extends TestCase
{
    use RefreshDatabase;

    public function test_navbar_shows_the_expected_links(): void
    {
        $response = $this->get('/foretag');

        $response->assertOk();
        $response->assertSee(route('companies.index') . '#industries', false);
        $response->assertSee(route('pages.show', 'om-oss'), false);
        $response->assertSee(route('pages.show', 'for-foretag'), false);
        $response->assertSee(__('layout.nav_favorites'));
        $response->assertSee(__('layout.nav_login'));
    }
}
