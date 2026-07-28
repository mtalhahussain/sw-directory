<?php

namespace Tests\Feature\Admin;

use App\Models\Company;
use App\Models\CompanyLead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeadControllerTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create();
    }

    public function test_guest_cannot_access_leads_index(): void
    {
        $this->get(route('admin.leads.index'))->assertRedirect(route('admin.login'));
    }

    public function test_index_lists_submitted_leads(): void
    {
        $company = Company::factory()->create(['company_name' => 'Sanitet Sverige AB']);
        CompanyLead::factory()->create(['company_id' => $company->id, 'name' => 'Anna Svensson']);

        $response = $this->actingAs($this->admin())->get(route('admin.leads.index'));

        $response->assertOk();
        $response->assertSee('Sanitet Sverige AB');
        $response->assertSee('Anna Svensson');
    }

    public function test_admin_can_delete_a_lead(): void
    {
        $company = Company::factory()->create();
        $lead = CompanyLead::factory()->create(['company_id' => $company->id]);

        $response = $this->actingAs($this->admin())->delete(route('admin.leads.destroy', $lead));

        $response->assertRedirect();
        $this->assertDatabaseMissing('company_leads', ['id' => $lead->id]);
    }
}
