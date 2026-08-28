<?php

namespace Tests\Feature;

use App\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyShowPagePartialsTest extends TestCase
{
    use RefreshDatabase;

    public function test_show_page_renders_gallery_image(): void
    {
        $company = Company::factory()->create();

        // No CompanyImage factory exists in this codebase — create the row directly,
        // matching how CompanyImage rows are created elsewhere without a factory.
        $company->images()->create([
            'image_path' => 'gallery/test-image.jpg',
            'caption'    => 'Vårt team i aktion',
            'type'       => 'gallery',
            'sort_order' => 0,
            'is_visible' => true,
        ]);

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertSee('Vårt team i aktion');
    }

    public function test_soft_deleted_company_profile_returns_not_found(): void
    {
        $company = Company::factory()->create();
        $company->delete();

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertNotFound();
    }
}
