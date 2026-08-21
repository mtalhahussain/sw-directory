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

    public function test_financials_render_after_board_management_on_premium_profile(): void
    {
        $company = Company::factory()->premium()->create([
            'ceo'           => 'Anna Andersson (f. 1975)',
            'board_members' => ['Erik Eriksson (f. 1980)'],
        ]);

        $company->financials()->create([
            'period_start' => '2023-01-01',
            'period_end'   => '2023-12-31',
            'net_revenue'  => 2000000,
        ]);

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();

        $html = $response->getContent();
        $boardPos = mb_strpos($html, 'Anna Andersson (f. 1975)');
        $financialsPos = mb_strpos($html, '2 000 000 kr');

        $this->assertNotFalse($boardPos);
        $this->assertNotFalse($financialsPos);
        $this->assertGreaterThan($boardPos, $financialsPos);
    }
}
