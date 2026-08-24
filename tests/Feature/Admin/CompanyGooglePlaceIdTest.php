<?php

namespace Tests\Feature\Admin;

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyGooglePlaceIdTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create();
    }

    public function test_admin_can_set_google_place_id_on_a_company(): void
    {
        $company = Company::factory()->create(['google_place_id' => null]);

        $response = $this->actingAs($this->admin())->put(route('admin.companies.update', $company), [
            'company_name'    => $company->company_name,
            'google_place_id' => 'ChIJN1t_tDeuEmsRUsoyG83frY4',
        ]);

        $response->assertRedirect(route('admin.companies.show', $company));
        $this->assertDatabaseHas('companies', [
            'id'              => $company->id,
            'google_place_id' => 'ChIJN1t_tDeuEmsRUsoyG83frY4',
        ]);
    }

    public function test_google_place_id_can_be_cleared(): void
    {
        $company = Company::factory()->create(['google_place_id' => 'old-id']);

        $this->actingAs($this->admin())->put(route('admin.companies.update', $company), [
            'company_name'    => $company->company_name,
            'google_place_id' => '',
        ]);

        $this->assertDatabaseHas('companies', [
            'id'              => $company->id,
            'google_place_id' => null,
        ]);
    }

    public function test_admin_store_generates_slug_for_manual_company_creation(): void
    {
        $response = $this->actingAs($this->admin())->post(route('admin.companies.store'), [
            'company_name'        => 'Test Company AB',
            'organization_number' => '5560123456',
            'status'              => 'active',
        ]);

        $response->assertRedirect();

        $company = Company::query()->first();

        $this->assertNotNull($company?->slug);
        $this->assertSame('test-company-ab-5560123456', $company->slug);
        $this->assertNotNull(route('companies.show', $company->slug));
    }

    public function test_admin_update_fills_blank_slug_for_existing_company(): void
    {
        $company = Company::factory()->create([
            'company_name' => 'Legacy Co AB',
            'organization_number' => '5560123456',
            'slug' => null,
        ]);

        $response = $this->actingAs($this->admin())->put(route('admin.companies.update', $company), [
            'company_name'        => 'Legacy Co AB',
            'organization_number' => '5560123456',
            'status'             => 'active',
        ]);

        $response->assertRedirect(route('admin.companies.show', $company));
        $company->refresh();

        $this->assertSame('legacy-co-ab-5560123456', $company->slug);
        $this->assertNotNull(route('companies.show', $company->slug));
    }
}
