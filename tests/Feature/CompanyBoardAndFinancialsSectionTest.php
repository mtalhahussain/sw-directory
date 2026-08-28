<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyCertification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyBoardAndFinancialsSectionTest extends TestCase
{
    use RefreshDatabase;

    public function test_free_profile_shows_financials_and_board_management(): void
    {
        $company = Company::factory()->create([
            'ceo'                 => 'Anna Andersson (f. 1975)',
            'company_signatories' => 'Firman tecknas av styrelsen gemensamt',
            'auditors'            => 'KPMG AB',
            'board_members'       => ['Erik Eriksson (f. 1980)', 'Maria Svensson (f. 1982)'],
            'management_roles'    => "Ledamot\tErik Eriksson\nSuppleant\tMaria Svensson",
        ]);

        $company->financials()->create([
            'period_start' => '2023-01-01',
            'period_end'   => '2023-12-31',
            'net_revenue'  => 1500000,
        ]);
        CompanyCertification::factory()->create([
            'company_id' => $company->id,
            'title'      => 'ISO 9001',
        ]);

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertSee('Anna Andersson (f. 1975)');
        $response->assertSee('KPMG AB');
        $response->assertSee('Erik Eriksson (f. 1980)');
        $response->assertSee('1 500 000 kr');
        $response->assertSee('ISO 9001');
    }

    public function test_premium_profile_shows_financials_and_board_management(): void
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
        CompanyCertification::factory()->create([
            'company_id' => $company->id,
            'title'      => 'Säker Vatten',
        ]);

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertSee('Anna Andersson (f. 1975)');
        $response->assertSee('Erik Eriksson (f. 1980)');
        $response->assertSee('2 000 000 kr');
        $response->assertSee('Säker Vatten');
    }
}
