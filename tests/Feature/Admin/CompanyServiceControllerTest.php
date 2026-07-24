<?php

namespace Tests\Feature\Admin;

use App\Models\Company;
use App\Models\CompanyService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyServiceControllerTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create();
    }

    public function test_guest_cannot_access_service_routes(): void
    {
        $company = Company::factory()->create();

        $this->get(route('admin.companies.services.create', $company))->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_create_a_service(): void
    {
        $company = Company::factory()->create();

        $response = $this->actingAs($this->admin())->post(
            route('admin.companies.services.store', $company),
            ['title' => 'Avloppsspolning', 'description' => 'Högtrycksspolning', 'icon' => 'bi-droplet', 'sort_order' => 1]
        );

        $response->assertRedirect(route('admin.companies.show', $company));
        $this->assertDatabaseHas('company_services', [
            'company_id' => $company->id,
            'title'      => 'Avloppsspolning',
        ]);
    }

    public function test_admin_can_update_a_service(): void
    {
        $company = Company::factory()->create();
        $service = CompanyService::factory()->create(['company_id' => $company->id, 'title' => 'Old']);

        $response = $this->actingAs($this->admin())->put(
            route('admin.companies.services.update', [$company, $service]),
            ['title' => 'New', 'description' => $service->description, 'icon' => $service->icon, 'sort_order' => 0]
        );

        $response->assertRedirect(route('admin.companies.show', $company));
        $this->assertDatabaseHas('company_services', ['id' => $service->id, 'title' => 'New']);
    }

    public function test_admin_can_delete_a_service(): void
    {
        $company = Company::factory()->create();
        $service = CompanyService::factory()->create(['company_id' => $company->id]);

        $response = $this->actingAs($this->admin())->delete(
            route('admin.companies.services.destroy', [$company, $service])
        );

        $response->assertRedirect(route('admin.companies.show', $company));
        $this->assertDatabaseMissing('company_services', ['id' => $service->id]);
    }

    public function test_cannot_update_a_service_belonging_to_a_different_company(): void
    {
        $company = Company::factory()->create();
        $otherCompany = Company::factory()->create();
        $service = CompanyService::factory()->create(['company_id' => $otherCompany->id]);

        $response = $this->actingAs($this->admin())->put(
            route('admin.companies.services.update', [$company, $service]),
            ['title' => 'Hacked', 'description' => 'x', 'icon' => 'x', 'sort_order' => 0]
        );

        $response->assertStatus(404);
    }
}
