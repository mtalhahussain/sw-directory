<?php

namespace Tests\Feature;

use App\Mail\CompanyLeadReceived;
use App\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PublicLeadSubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitor_can_submit_a_lead(): void
    {
        $company = Company::factory()->create(['email' => 'kontakt@example.se']);

        $response = $this->post(route('companies.leads.store', $company->slug), [
            'name'    => 'Anna Svensson',
            'contact' => '070-1234567',
            'message' => 'Kan ni offerera en badrumsrenovering?',
        ]);

        $response->assertRedirect(route('companies.show', $company->slug));
        $this->assertDatabaseHas('company_leads', [
            'company_id' => $company->id,
            'name'       => 'Anna Svensson',
            'contact'    => '070-1234567',
        ]);
    }

    public function test_email_is_sent_to_company_when_email_is_set(): void
    {
        Mail::fake();

        $company = Company::factory()->create(['email' => 'kontakt@example.se']);

        $this->post(route('companies.leads.store', $company->slug), [
            'name'    => 'Anna Svensson',
            'contact' => '070-1234567',
            'message' => 'Kan ni offerera en badrumsrenovering?',
        ]);

        Mail::assertSent(CompanyLeadReceived::class, function (CompanyLeadReceived $mail) use ($company) {
            return $mail->hasTo($company->email);
        });
    }

    public function test_no_email_is_sent_but_lead_is_still_saved_when_company_has_no_email(): void
    {
        Mail::fake();

        $company = Company::factory()->create(['email' => null]);

        $response = $this->post(route('companies.leads.store', $company->slug), [
            'name'    => 'Anna Svensson',
            'contact' => '070-1234567',
            'message' => 'Kan ni offerera en badrumsrenovering?',
        ]);

        $response->assertRedirect(route('companies.show', $company->slug));
        $this->assertDatabaseHas('company_leads', ['company_id' => $company->id]);
        Mail::assertNothingSent();
    }

    public function test_lead_requires_name_contact_and_message(): void
    {
        $company = Company::factory()->create();

        $response = $this->post(route('companies.leads.store', $company->slug), []);

        $response->assertSessionHasErrors(['name', 'contact', 'message']);
    }

    public function test_mail_failure_does_not_prevent_the_lead_from_being_saved_or_break_the_response(): void
    {
        Mail::shouldReceive('to->send')->andThrow(new \RuntimeException('SMTP connection failed'));

        $company = Company::factory()->create(['email' => 'kontakt@example.se']);

        $response = $this->post(route('companies.leads.store', $company->slug), [
            'name'    => 'Anna Svensson',
            'contact' => '070-1234567',
            'message' => 'Kan ni offerera en badrumsrenovering?',
        ]);

        $response->assertRedirect(route('companies.show', $company->slug));
        $this->assertDatabaseHas('company_leads', [
            'company_id' => $company->id,
            'name'       => 'Anna Svensson',
        ]);
    }
}
