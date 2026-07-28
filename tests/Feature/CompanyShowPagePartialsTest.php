<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyReview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyShowPagePartialsTest extends TestCase
{
    use RefreshDatabase;

    public function test_show_page_renders_gallery_image_and_approved_review(): void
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

        CompanyReview::factory()->approved()->create([
            'company_id'  => $company->id,
            'author_name' => 'Johan E.',
            'comment'     => 'Snabb service och väldigt professionellt bemötande.',
        ]);

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertSee('Vårt team i aktion');
        $response->assertSee('Johan E.');
        $response->assertSee('Snabb service och väldigt professionellt bemötande.');
    }
}
