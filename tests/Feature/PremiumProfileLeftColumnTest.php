<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PremiumProfileLeftColumnTest extends TestCase
{
    use RefreshDatabase;

    public function test_services_render_when_present(): void
    {
        $company = Company::factory()->premium()->create();
        CompanyService::factory()->create([
            'company_id'  => $company->id,
            'title'       => 'Avloppsspolning',
            'description' => 'Högtrycksspolning av avlopp för borttagning av fett, slam och stopp.',
        ]);

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertSee('Avloppsspolning');
    }

    public function test_lead_form_is_present_with_correct_action(): void
    {
        $company = Company::factory()->premium()->create();

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertSee(route('companies.leads.store', $company->slug), false);
    }

    public function test_map_link_uses_full_address(): void
    {
        $company = Company::factory()->premium()->create([
            'street_address' => 'Stortorget 12',
            'postal_code'    => '703 61',
            'city'           => 'Örebro',
        ]);

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertSee(urlencode($company->full_address), false);
    }
}
