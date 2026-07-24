<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\CompanyReview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyContentRelationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_has_all_six_new_relations(): void
    {
        $company = Company::factory()->create();

        $company->openingHours()->create(['day_of_week' => 0, 'is_closed' => true]);
        $company->socials()->create(['platform' => 'facebook', 'url' => 'https://facebook.com/test']);
        $company->faqs()->create(['question' => 'Q?', 'answer' => 'A.', 'sort_order' => 0]);
        $company->certifications()->create(['title' => 'ISO 9001', 'sort_order' => 0]);
        $company->services()->create(['title' => 'Målning', 'sort_order' => 0]);
        $company->reviews()->create(['author_name' => 'Anna', 'rating' => 5, 'comment' => 'Bra!', 'is_approved' => true]);

        $company->refresh();

        $this->assertCount(1, $company->openingHours);
        $this->assertCount(1, $company->socials);
        $this->assertCount(1, $company->faqs);
        $this->assertCount(1, $company->certifications);
        $this->assertCount(1, $company->services);
        $this->assertCount(1, $company->reviews);
    }

    public function test_approved_reviews_relation_only_returns_approved(): void
    {
        $company = Company::factory()->create();

        $company->reviews()->create(['author_name' => 'Approved', 'rating' => 5, 'comment' => 'Good', 'is_approved' => true]);
        $company->reviews()->create(['author_name' => 'Pending', 'rating' => 3, 'comment' => 'Meh', 'is_approved' => false]);

        $this->assertCount(1, $company->approvedReviews);
        $this->assertEquals('Approved', $company->approvedReviews->first()->author_name);
    }

    public function test_average_rating_and_reviews_count_ignore_unapproved(): void
    {
        $company = Company::factory()->create();

        $company->reviews()->create(['author_name' => 'A', 'rating' => 4, 'comment' => '.', 'is_approved' => true]);
        $company->reviews()->create(['author_name' => 'B', 'rating' => 2, 'comment' => '.', 'is_approved' => true]);
        $company->reviews()->create(['author_name' => 'C', 'rating' => 5, 'comment' => '.', 'is_approved' => false]);

        $company->refresh();

        $this->assertEquals(3.0, $company->average_rating);
        $this->assertEquals(2, $company->reviews_count);
    }

    public function test_average_rating_is_null_and_count_is_zero_with_no_approved_reviews(): void
    {
        $company = Company::factory()->create();

        $company->reviews()->create(['author_name' => 'C', 'rating' => 5, 'comment' => '.', 'is_approved' => false]);

        $company->refresh();

        $this->assertNull($company->average_rating);
        $this->assertEquals(0, $company->reviews_count);
    }
}
