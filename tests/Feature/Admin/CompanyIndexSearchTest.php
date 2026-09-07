<?php

namespace Tests\Feature\Admin;

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyIndexSearchTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create();
    }

    public function test_search_finds_company_by_organization_number(): void
    {
        $target = Company::factory()->create(['organization_number' => '5566771234']);
        Company::factory()->create(['organization_number' => '1112223333']);

        $response = $this->actingAs($this->admin())
            ->get(route('admin.companies.index', ['q' => '5566771234']));

        $response->assertOk();
        $response->assertSee($target->company_name);
    }

    public function test_search_finds_company_by_name(): void
    {
        $target = Company::factory()->create(['company_name' => 'Acme Bygg AB']);
        Company::factory()->create(['company_name' => 'Totally Different Corp']);

        $response = $this->actingAs($this->admin())
            ->get(route('admin.companies.index', ['q' => 'Acme']));

        $response->assertOk();
        $response->assertSee($target->company_name);
    }

    public function test_search_finds_company_by_city(): void
    {
        $target = Company::factory()->create(['city' => 'Stockholm']);
        Company::factory()->create(['city' => 'Gothenburg']);

        $response = $this->actingAs($this->admin())
            ->get(route('admin.companies.index', ['q' => 'Stockholm']));

        $response->assertOk();
        $response->assertSee($target->company_name);
    }

    public function test_search_excludes_non_matching_companies(): void
    {
        Company::factory()->create(['organization_number' => '5566771234', 'company_name' => 'Match Me AB', 'city' => 'Stockholm']);
        $other = Company::factory()->create(['organization_number' => '9998887777', 'company_name' => 'No Match Corp', 'city' => 'Malmo']);

        $response = $this->actingAs($this->admin())
            ->get(route('admin.companies.index', ['q' => '5566771234']));

        $response->assertOk();
        $response->assertDontSee($other->company_name);
    }
}
