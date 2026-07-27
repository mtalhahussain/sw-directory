<?php

namespace Tests\Feature;

use App\Models\Company;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicReviewSubmissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitor_can_submit_a_review(): void
    {
        $company = Company::factory()->create();

        $response = $this->post(route('companies.reviews.store', $company->slug), [
            'author_name' => 'Anna Svensson',
            'rating'      => 5,
            'comment'     => 'Mycket bra service!',
        ]);

        $response->assertRedirect(route('companies.show', $company->slug));
        $this->assertDatabaseHas('company_reviews', [
            'company_id'  => $company->id,
            'author_name' => 'Anna Svensson',
            'is_approved' => false,
        ]);
    }

    public function test_submitted_review_is_not_approved_and_not_publicly_visible(): void
    {
        $company = Company::factory()->create();

        $this->post(route('companies.reviews.store', $company->slug), [
            'author_name' => 'Anna Svensson',
            'rating'      => 5,
            'comment'     => 'Mycket bra service!',
        ]);

        $company->refresh();

        $this->assertCount(0, $company->approvedReviews);
        $this->assertCount(1, $company->reviews);
    }

    public function test_review_requires_a_rating_between_1_and_5(): void
    {
        $company = Company::factory()->create();

        $response = $this->post(route('companies.reviews.store', $company->slug), [
            'author_name' => 'Anna Svensson',
            'rating'      => 6,
            'comment'     => 'Test',
        ]);

        $response->assertSessionHasErrors('rating');
    }

    public function test_review_requires_author_name_and_comment(): void
    {
        $company = Company::factory()->create();

        $response = $this->post(route('companies.reviews.store', $company->slug), []);

        $response->assertSessionHasErrors(['author_name', 'rating', 'comment']);
    }
}
