<?php

namespace Tests\Feature\Admin;

use App\Models\Company;
use App\Models\CompanyFaq;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyShowPageContentSectionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_show_page_lists_faqs_and_links_to_the_other_new_sections(): void
    {
        $company = Company::factory()->create();
        CompanyFaq::factory()->create(['company_id' => $company->id, 'question' => 'Är ni certifierade?']);

        $response = $this->actingAs(User::factory()->create())->get(route('admin.companies.show', $company));

        $response->assertOk();
        $response->assertSee('Är ni certifierade?');
        $response->assertSee(route('admin.companies.opening-hours.edit', $company));
        $response->assertSee(route('admin.companies.socials.edit', $company));
        $response->assertSee(route('admin.companies.faqs.create', $company));
        $response->assertSee(route('admin.companies.certifications.create', $company));
        $response->assertSee(route('admin.companies.services.create', $company));
    }
}
