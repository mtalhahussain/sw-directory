<?php

namespace Tests\Feature\Admin;

use App\Models\Company;
use App\Models\CompanyCertification;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyCertificationControllerTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create();
    }

    public function test_guest_cannot_access_certification_routes(): void
    {
        $company = Company::factory()->create();

        $this->get(route('admin.companies.certifications.create', $company))->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_create_a_certification(): void
    {
        $company = Company::factory()->create();

        $response = $this->actingAs($this->admin())->post(
            route('admin.companies.certifications.store', $company),
            ['title' => 'ISO 9001', 'icon' => 'bi-patch-check-fill', 'sort_order' => 1]
        );

        $response->assertRedirect(route('admin.companies.show', $company));
        $this->assertDatabaseHas('company_certifications', [
            'company_id' => $company->id,
            'title'      => 'ISO 9001',
        ]);
    }

    public function test_admin_can_update_a_certification(): void
    {
        $company = Company::factory()->create();
        $cert = CompanyCertification::factory()->create(['company_id' => $company->id, 'title' => 'Old']);

        $response = $this->actingAs($this->admin())->put(
            route('admin.companies.certifications.update', [$company, $cert]),
            ['title' => 'New', 'icon' => $cert->icon, 'sort_order' => 0]
        );

        $response->assertRedirect(route('admin.companies.show', $company));
        $this->assertDatabaseHas('company_certifications', ['id' => $cert->id, 'title' => 'New']);
    }

    public function test_admin_can_delete_a_certification(): void
    {
        $company = Company::factory()->create();
        $cert = CompanyCertification::factory()->create(['company_id' => $company->id]);

        $response = $this->actingAs($this->admin())->delete(
            route('admin.companies.certifications.destroy', [$company, $cert])
        );

        $response->assertRedirect(route('admin.companies.show', $company));
        $this->assertDatabaseMissing('company_certifications', ['id' => $cert->id]);
    }

    public function test_cannot_update_a_certification_belonging_to_a_different_company(): void
    {
        $company = Company::factory()->create();
        $otherCompany = Company::factory()->create();
        $cert = CompanyCertification::factory()->create(['company_id' => $otherCompany->id]);

        $response = $this->actingAs($this->admin())->put(
            route('admin.companies.certifications.update', [$company, $cert]),
            ['title' => 'Hacked', 'icon' => 'x', 'sort_order' => 0]
        );

        $response->assertStatus(404);
    }
}
