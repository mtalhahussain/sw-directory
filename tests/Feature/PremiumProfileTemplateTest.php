<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyOpeningHour;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PremiumProfileTemplateTest extends TestCase
{
    use RefreshDatabase;

    public function test_premium_company_renders_the_premium_template(): void
    {
        $company = Company::factory()->premium()->create(['phone' => '019-123456']);

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertSee('Kontakta oss');
        $response->assertSee('019-123456');
    }

    public function test_non_premium_company_does_not_render_the_premium_template(): void
    {
        $company = Company::factory()->create();

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertDontSee('Kontakta oss');
    }

    public function test_todays_opening_hour_accessor_returns_todays_row(): void
    {
        $company = Company::factory()->create();
        $todayIndex = (int) now()->format('N') - 1;

        $todayRow = CompanyOpeningHour::factory()->create([
            'company_id'  => $company->id,
            'day_of_week' => $todayIndex,
            'is_closed'   => false,
            'open_time'   => '09:00:00',
            'close_time'  => '17:00:00',
        ]);

        $company->refresh();

        $this->assertEquals($todayRow->id, $company->today_opening_hour?->id);
    }
}
