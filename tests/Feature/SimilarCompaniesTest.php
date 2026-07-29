<?php

namespace Tests\Feature;

use App\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SimilarCompaniesTest extends TestCase
{
    use RefreshDatabase;

    public function test_shows_same_industry_and_city_matches(): void
    {
        $company = Company::factory()->create([
            'company_name'             => 'Huvudbolaget AB',
            'industry_classification'  => 'Målare',
            'city'                     => 'Västerås',
        ]);

        Company::factory()->create([
            'company_name'             => 'Måleri Västerås AB',
            'industry_classification'  => 'Målare',
            'city'                     => 'Västerås',
        ]);

        Company::factory()->create([
            'company_name'             => 'Måleri Göteborg AB',
            'industry_classification'  => 'Målare',
            'city'                     => 'Göteborg',
        ]);

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertSee('Måleri Västerås AB');
        $response->assertDontSee('Måleri Göteborg AB');
    }

    public function test_falls_back_to_same_industry_any_city_when_zero_city_matches(): void
    {
        $company = Company::factory()->create([
            'company_name'            => 'Huvudbolaget AB',
            'industry_classification' => 'Målare',
            'city'                    => 'Västerås',
        ]);

        Company::factory()->create([
            'company_name'            => 'Målarfirman i Uppsala AB',
            'industry_classification' => 'Målare',
            'city'                    => 'Uppsala',
        ]);

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertSee('Målarfirman i Uppsala AB');
    }

    public function test_similar_companies_section_is_omitted_when_no_matches_exist(): void
    {
        $company = Company::factory()->create([
            'company_name'             => 'Ensamt Bolag AB',
            'industry_classification'  => 'Helt Unik Bransch XYZ',
        ]);

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertDontSee(__('companies.similar_companies_title', ['city' => $company->city]));
    }

    public function test_similar_companies_is_empty_when_industry_classification_is_null(): void
    {
        $company = Company::factory()->create([
            'company_name'             => 'Utan Bransch AB',
            'industry_classification'  => null,
        ]);

        Company::factory()->create([
            'company_name'             => 'Annat Bolag Utan Bransch AB',
            'industry_classification'  => null,
            'city'                     => $company->city,
        ]);

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertDontSee('Annat Bolag Utan Bransch AB');
    }

    public function test_falls_back_to_any_city_when_current_company_has_no_city(): void
    {
        $company = Company::factory()->create([
            'company_name'             => 'Bolag Utan Ort AB',
            'industry_classification'  => 'Målare',
            'city'                     => null,
        ]);

        Company::factory()->create([
            'company_name'             => 'Målare i Uppsala AB',
            'industry_classification'  => 'Målare',
            'city'                     => 'Uppsala',
        ]);

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertSee('Målare i Uppsala AB');
    }
}
