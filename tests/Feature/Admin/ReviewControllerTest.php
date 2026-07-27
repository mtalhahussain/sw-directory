<?php

namespace Tests\Feature\Admin;

use App\Models\Company;
use App\Models\CompanyReview;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewControllerTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create();
    }

    public function test_guest_cannot_access_review_moderation(): void
    {
        $this->get(route('admin.reviews.index'))->assertRedirect(route('admin.login'));
    }

    public function test_index_lists_pending_reviews_by_default(): void
    {
        $company = Company::factory()->create();
        $pending = CompanyReview::factory()->create(['company_id' => $company->id, 'author_name' => 'Pending Person']);
        CompanyReview::factory()->approved()->create(['company_id' => $company->id, 'author_name' => 'Approved Person']);

        $response = $this->actingAs($this->admin())->get(route('admin.reviews.index'));

        $response->assertOk();
        $response->assertSee('Pending Person');
        $response->assertDontSee('Approved Person');
    }

    public function test_index_can_filter_to_approved_reviews(): void
    {
        $company = Company::factory()->create();
        CompanyReview::factory()->create(['company_id' => $company->id, 'author_name' => 'Pending Person']);
        CompanyReview::factory()->approved()->create(['company_id' => $company->id, 'author_name' => 'Approved Person']);

        $response = $this->actingAs($this->admin())->get(route('admin.reviews.index', ['filter' => 'approved']));

        $response->assertOk();
        $response->assertSee('Approved Person');
        $response->assertDontSee('Pending Person');
    }

    public function test_admin_can_approve_a_review(): void
    {
        $company = Company::factory()->create();
        $review = CompanyReview::factory()->create(['company_id' => $company->id]);

        $response = $this->actingAs($this->admin())->patch(route('admin.reviews.approve', $review));

        $response->assertRedirect();
        $this->assertDatabaseHas('company_reviews', ['id' => $review->id, 'is_approved' => true]);
    }

    public function test_admin_can_delete_a_review(): void
    {
        $company = Company::factory()->create();
        $review = CompanyReview::factory()->create(['company_id' => $company->id]);

        $response = $this->actingAs($this->admin())->delete(route('admin.reviews.destroy', $review));

        $response->assertRedirect();
        $this->assertDatabaseMissing('company_reviews', ['id' => $review->id]);
    }
}
