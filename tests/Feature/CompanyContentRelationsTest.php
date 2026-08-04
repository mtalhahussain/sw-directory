<?php

namespace Tests\Feature;

use App\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyContentRelationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_has_all_five_content_relations(): void
    {
        $company = Company::factory()->create();

        $company->openingHours()->create(['day_of_week' => 0, 'is_closed' => true]);
        $company->socials()->create(['platform' => 'facebook', 'url' => 'https://facebook.com/test']);
        $company->faqs()->create(['question' => 'Q?', 'answer' => 'A.', 'sort_order' => 0]);
        $company->certifications()->create(['title' => 'ISO 9001', 'sort_order' => 0]);
        $company->services()->create(['title' => 'Målning', 'sort_order' => 0]);

        $company->refresh();

        $this->assertCount(1, $company->openingHours);
        $this->assertCount(1, $company->socials);
        $this->assertCount(1, $company->faqs);
        $this->assertCount(1, $company->certifications);
        $this->assertCount(1, $company->services);
    }
}
