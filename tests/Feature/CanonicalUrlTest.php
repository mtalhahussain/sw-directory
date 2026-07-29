<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CanonicalUrlTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_includes_a_canonical_link(): void
    {
        $response = $this->get('/foretag');

        $response->assertOk();
        $response->assertSee('rel="canonical"', false);
        $response->assertSee('href="' . url('/foretag') . '"', false);
    }
}
