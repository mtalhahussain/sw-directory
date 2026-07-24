<?php

namespace Tests\Feature\Admin;

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyOpeningHourControllerTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create();
    }

    public function test_guest_cannot_access_opening_hours_edit(): void
    {
        $company = Company::factory()->create();

        $this->get(route('admin.companies.opening-hours.edit', $company))->assertRedirect(route('admin.login'));
    }

    public function test_edit_page_shows_all_seven_days_even_when_none_exist_yet(): void
    {
        $company = Company::factory()->create();

        $response = $this->actingAs($this->admin())->get(route('admin.companies.opening-hours.edit', $company));

        $response->assertOk();
        $this->assertCount(7, $company->openingHours()->get());
    }

    public function test_update_upserts_all_seven_days_in_one_request(): void
    {
        $company = Company::factory()->create();

        $days = [];
        for ($i = 0; $i < 7; $i++) {
            $days[$i] = [
                'is_closed'  => $i === 6, // Sunday closed
                'open_time'  => $i === 6 ? null : '09:00',
                'close_time' => $i === 6 ? null : '17:00',
            ];
        }

        $response = $this->actingAs($this->admin())->put(
            route('admin.companies.opening-hours.update', $company),
            ['days' => $days]
        );

        $response->assertRedirect(route('admin.companies.show', $company));

        $this->assertDatabaseHas('company_opening_hours', [
            'company_id'  => $company->id,
            'day_of_week' => 6,
            'is_closed'   => true,
        ]);
        $this->assertDatabaseHas('company_opening_hours', [
            'company_id'  => $company->id,
            'day_of_week' => 0,
            'is_closed'   => false,
        ]);
        $this->assertCount(7, $company->openingHours()->get());
    }

    public function test_update_is_idempotent_and_does_not_create_duplicate_rows(): void
    {
        $company = Company::factory()->create();

        $days = [];
        for ($i = 0; $i < 7; $i++) {
            $days[$i] = ['is_closed' => true, 'open_time' => null, 'close_time' => null];
        }

        $this->actingAs($this->admin())->put(route('admin.companies.opening-hours.update', $company), ['days' => $days]);
        $this->actingAs($this->admin())->put(route('admin.companies.opening-hours.update', $company), ['days' => $days]);

        $this->assertCount(7, $company->openingHours()->get());
    }
}
