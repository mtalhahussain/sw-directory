<?php

namespace Tests\Feature;

use App\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyLeadRelationTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_has_leads_relation(): void
    {
        $company = Company::factory()->create();

        $company->leads()->create([
            'name'    => 'Anna Svensson',
            'contact' => '070-1234567',
            'message' => 'Kan ni offerera en badrumsrenovering?',
        ]);

        $company->refresh();

        $this->assertCount(1, $company->leads);
        $this->assertEquals('Anna Svensson', $company->leads->first()->name);
    }

    public function test_lead_factory_creates_valid_record(): void
    {
        $this->assertNotNull(\App\Models\CompanyLead::factory()->create());
    }
}
