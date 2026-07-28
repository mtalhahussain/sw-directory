<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyCertification;
use App\Models\CompanyFaq;
use App\Models\CompanyOpeningHour;
use App\Models\CompanySocial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PremiumProfileRightColumnTest extends TestCase
{
    use RefreshDatabase;

    public function test_opening_hours_and_socials_render_in_contact_card(): void
    {
        $company = Company::factory()->premium()->create();

        $todayIndex = (int) now()->format('N') - 1;
        CompanyOpeningHour::factory()->create([
            'company_id'  => $company->id,
            'day_of_week' => $todayIndex,
            'is_closed'   => false,
            'open_time'   => '07:00:00',
            'close_time'  => '18:00:00',
        ]);

        CompanySocial::factory()->create([
            'company_id' => $company->id,
            'platform'   => 'facebook',
            'url'        => 'https://facebook.com/sanitetsverige',
        ]);

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertSee('07:00');
        $response->assertSee('18:00');
        $response->assertSee('https://facebook.com/sanitetsverige', false);
    }

    public function test_certifications_render(): void
    {
        $company = Company::factory()->premium()->create();
        CompanyCertification::factory()->create([
            'company_id' => $company->id,
            'title'      => 'Auktoriserat VVS-företag',
        ]);

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertSee('Auktoriserat VVS-företag');
    }

    public function test_faqs_render(): void
    {
        $company = Company::factory()->premium()->create();
        CompanyFaq::factory()->create([
            'company_id' => $company->id,
            'question'   => 'Hur snabbt kan ni vara på plats?',
        ]);

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertSee('Hur snabbt kan ni vara på plats?');
    }
}
