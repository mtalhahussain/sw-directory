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
        $company = Company::factory()->premium()->create(['email' => 'kontakt@example.se']);

        $response = $this->post(route('companies.leads.store', $company->slug), [
            'name'    => 'Anna Svensson',
            'contact' => 'anna@example.com',
            'message' => 'Kan ni offerera en badrumsrenovering?',
        ]);

        $response->assertRedirect(route('companies.show', $company->slug));
        $this->assertDatabaseHas('company_leads', [
            'company_id' => $company->id,
            'name'       => 'Anna Svensson',
            'contact'    => 'anna@example.com',
        ]);
    }

    public function test_email_is_sent_to_company_when_email_is_set(): void
    {
        Mail::fake();
        config([
            'mail.from.address' => 'forfragan@foretagskatalogen.se',
            'mail.from.name'    => 'Företagskatalogen.se',
        ]);

        $company = Company::factory()->premium()->create(['email' => 'kontakt@example.se']);

        $this->post(route('companies.leads.store', $company->slug), [
            'name'    => 'Anna Svensson',
            'contact' => 'anna@example.com',
            'message' => 'Kan ni offerera en badrumsrenovering?',
        ]);

        Mail::assertSent(CompanyLeadReceived::class, function (CompanyLeadReceived $mail) use ($company) {
            $mail->build();

            return $mail->hasTo($company->email)
                && $mail->hasReplyTo('anna@example.com')
                && $mail->hasFrom('forfragan@foretagskatalogen.se', 'Företagskatalogen.se');
        });
    }

    public function test_no_email_is_sent_but_lead_is_still_saved_when_company_has_no_email(): void
    {
        Mail::fake();

        $company = Company::factory()->premium()->create(['email' => null]);

        $response = $this->post(route('companies.leads.store', $company->slug), [
            'name'    => 'Anna Svensson',
            'contact' => 'anna@example.com',
            'message' => 'Kan ni offerera en badrumsrenovering?',
        ]);

        $response->assertRedirect(route('companies.show', $company->slug));
        $this->assertDatabaseHas('company_leads', ['company_id' => $company->id]);
        Mail::assertNothingSent();
    }

    public function test_lead_requires_name_contact_and_message(): void
    {
        $company = Company::factory()->premium()->create();

        $response = $this->post(route('companies.leads.store', $company->slug), []);

        $response->assertSessionHasErrors(['name', 'contact', 'message']);
    }

    public function test_mail_failure_does_not_prevent_the_lead_from_being_saved_or_break_the_response(): void
    {
        Mail::shouldReceive('to->send')->andThrow(new \RuntimeException('SMTP connection failed'));

        $company = Company::factory()->premium()->create(['email' => 'kontakt@example.se']);

        $response = $this->post(route('companies.leads.store', $company->slug), [
            'name'    => 'Anna Svensson',
            'contact' => 'anna@example.com',
            'message' => 'Kan ni offerera en badrumsrenovering?',
        ]);

        $response->assertRedirect(route('companies.show', $company->slug));
        $this->assertDatabaseHas('company_leads', [
            'company_id' => $company->id,
            'name'       => 'Anna Svensson',
        ]);
    }

    public function test_non_premium_company_cannot_receive_a_lead(): void
    {
        Mail::fake();

        $company = Company::factory()->create(['email' => 'kontakt@example.se']);

        $response = $this->post(route('companies.leads.store', $company->slug), [
            'name'    => 'Anna Svensson',
            'contact' => 'anna@example.com',
            'message' => 'Kan ni offerera en badrumsrenovering?',
        ]);

        $response->assertNotFound();
        $this->assertDatabaseCount('company_leads', 0);
        Mail::assertNothingSent();
    }

    public function test_contact_must_be_an_email_address(): void
    {
        $company = Company::factory()->premium()->create();

        $response = $this->post(route('companies.leads.store', $company->slug), [
            'name'    => 'Anna Svensson',
            'contact' => '070-1234567',
            'message' => 'Kan ni offerera en badrumsrenovering?',
        ]);

        $response->assertSessionHasErrors(['contact']);
        $this->assertDatabaseCount('company_leads', 0);
    }
}
