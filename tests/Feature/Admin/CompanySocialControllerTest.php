<?php

namespace Tests\Feature\Admin;

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanySocialControllerTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create();
    }

    public function test_guest_cannot_access_socials_edit(): void
    {
        $company = Company::factory()->create();

        $this->get(route('admin.companies.socials.edit', $company))->assertRedirect(route('admin.login'));
    }

    public function test_edit_page_shows_all_four_platforms_even_when_none_exist_yet(): void
    {
        $company = Company::factory()->create();

        $response = $this->actingAs($this->admin())->get(route('admin.companies.socials.edit', $company));

        $response->assertOk();
        $this->assertCount(4, $company->socials()->get());
    }

    public function test_update_upserts_all_four_platforms_in_one_request(): void
    {
        $company = Company::factory()->create();

        $response = $this->actingAs($this->admin())->put(
            route('admin.companies.socials.update', $company),
            ['urls' => [
                'facebook'  => 'https://facebook.com/test',
                'instagram' => 'https://instagram.com/test',
                'linkedin'  => '',
                'google'    => '',
            ]]
        );

        $response->assertRedirect(route('admin.companies.show', $company));

        $this->assertDatabaseHas('company_socials', [
            'company_id' => $company->id,
            'platform'   => 'facebook',
            'url'        => 'https://facebook.com/test',
        ]);
        $this->assertCount(4, $company->socials()->get());
    }

    public function test_update_is_idempotent_and_does_not_create_duplicate_rows(): void
    {
        $company = Company::factory()->create();

        $urls = ['facebook' => '', 'instagram' => '', 'linkedin' => '', 'google' => ''];

        $this->actingAs($this->admin())->put(route('admin.companies.socials.update', $company), ['urls' => $urls]);
        $this->actingAs($this->admin())->put(route('admin.companies.socials.update', $company), ['urls' => $urls]);

        $this->assertCount(4, $company->socials()->get());
    }
}
