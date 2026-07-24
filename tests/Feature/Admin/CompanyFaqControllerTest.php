<?php

namespace Tests\Feature\Admin;

use App\Models\Company;
use App\Models\CompanyFaq;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyFaqControllerTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create();
    }

    public function test_guest_cannot_access_faq_routes(): void
    {
        $company = Company::factory()->create();

        $this->get(route('admin.companies.faqs.create', $company))->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_create_a_faq(): void
    {
        $company = Company::factory()->create();

        $response = $this->actingAs($this->admin())->post(
            route('admin.companies.faqs.store', $company),
            ['question' => 'Vad kostar det?', 'answer' => 'Det beror på.', 'sort_order' => 1]
        );

        $response->assertRedirect(route('admin.companies.show', $company));
        $this->assertDatabaseHas('company_faqs', [
            'company_id' => $company->id,
            'question'   => 'Vad kostar det?',
        ]);
    }

    public function test_admin_can_update_a_faq(): void
    {
        $company = Company::factory()->create();
        $faq = CompanyFaq::factory()->create(['company_id' => $company->id, 'question' => 'Old?']);

        $response = $this->actingAs($this->admin())->put(
            route('admin.companies.faqs.update', [$company, $faq]),
            ['question' => 'New?', 'answer' => $faq->answer, 'sort_order' => 0]
        );

        $response->assertRedirect(route('admin.companies.show', $company));
        $this->assertDatabaseHas('company_faqs', ['id' => $faq->id, 'question' => 'New?']);
    }

    public function test_admin_can_delete_a_faq(): void
    {
        $company = Company::factory()->create();
        $faq = CompanyFaq::factory()->create(['company_id' => $company->id]);

        $response = $this->actingAs($this->admin())->delete(
            route('admin.companies.faqs.destroy', [$company, $faq])
        );

        $response->assertRedirect(route('admin.companies.show', $company));
        $this->assertDatabaseMissing('company_faqs', ['id' => $faq->id]);
    }

    public function test_cannot_update_a_faq_belonging_to_a_different_company(): void
    {
        $company = Company::factory()->create();
        $otherCompany = Company::factory()->create();
        $faq = CompanyFaq::factory()->create(['company_id' => $otherCompany->id]);

        $response = $this->actingAs($this->admin())->put(
            route('admin.companies.faqs.update', [$company, $faq]),
            ['question' => 'Hacked?', 'answer' => 'x', 'sort_order' => 0]
        );

        $response->assertStatus(404);
    }
}
