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
}
