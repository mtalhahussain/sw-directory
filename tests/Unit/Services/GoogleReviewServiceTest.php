<?php

namespace Tests\Unit\Services;

use App\Models\Company;
use App\Services\GoogleReviewService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class GoogleReviewServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_unavailable_when_no_place_id_is_set(): void
    {
        Http::fake();

        $company = Company::factory()->create(['google_place_id' => null]);

        $result = (new GoogleReviewService)->getReviews($company);

        $this->assertFalse($result['available']);
        Http::assertNothingSent();
    }

    public function test_returns_available_with_rating_and_reviews_on_success(): void
    {
        $company = Company::factory()->create(['google_place_id' => 'abc123']);

        Http::fake([
            'maps.googleapis.com/*' => Http::response([
                'status' => 'OK',
                'result' => [
                    'rating' => 4.5,
                    'user_ratings_total' => 120,
                    'url' => 'https://maps.google.com/?cid=123',
                    'reviews' => [
                        [
                            'author_name' => 'Anna',
                            'rating' => 5,
                            'text' => 'Bra!',
                            'relative_time_description' => 'a week ago',
                        ],
                    ],
                ],
            ], 200),
        ]);

        $result = (new GoogleReviewService)->getReviews($company);

        $this->assertTrue($result['available']);
        $this->assertSame(4.5, $result['rating']);
        $this->assertSame(120, $result['total_ratings']);
        $this->assertSame('https://maps.google.com/?cid=123', $result['map_url']);
        $this->assertCount(1, $result['reviews']);
        $this->assertSame('Anna', $result['reviews'][0]['author']);
        $this->assertSame('Bra!', $result['reviews'][0]['text']);
    }

    public function test_returns_unavailable_when_google_status_is_not_ok(): void
    {
        $company = Company::factory()->create(['google_place_id' => 'bad-id']);

        Http::fake([
            'maps.googleapis.com/*' => Http::response(['status' => 'NOT_FOUND'], 200),
        ]);

        $result = (new GoogleReviewService)->getReviews($company);

        $this->assertFalse($result['available']);
    }

    public function test_returns_unavailable_on_connection_exception(): void
    {
        $company = Company::factory()->create(['google_place_id' => 'abc123']);

        Http::fake(function () {
            throw new ConnectionException('Connection timed out');
        });

        $result = (new GoogleReviewService)->getReviews($company);

        $this->assertFalse($result['available']);
    }

    public function test_second_call_uses_cache_and_does_not_call_http_again(): void
    {
        $company = Company::factory()->create(['google_place_id' => 'abc123']);

        Http::fake([
            'maps.googleapis.com/*' => Http::response([
                'status' => 'OK',
                'result' => ['rating' => 4.0, 'user_ratings_total' => 10, 'reviews' => []],
            ], 200),
        ]);

        (new GoogleReviewService)->getReviews($company);
        (new GoogleReviewService)->getReviews($company);

        Http::assertSentCount(1);
    }

    public function test_failed_lookup_is_cached_briefly_to_avoid_hammering_the_api(): void
    {
        $company = Company::factory()->create(['google_place_id' => 'abc123']);

        Http::fake([
            'maps.googleapis.com/*' => Http::response(['status' => 'UNKNOWN_ERROR'], 500),
        ]);

        $first = (new GoogleReviewService)->getReviews($company);
        $second = (new GoogleReviewService)->getReviews($company);

        $this->assertFalse($first['available']);
        $this->assertFalse($second['available']);
        Http::assertSentCount(1);
    }

    public function test_only_the_first_five_reviews_are_returned(): void
    {
        $company = Company::factory()->create(['google_place_id' => 'abc123']);

        $reviews = [];
        for ($i = 1; $i <= 7; $i++) {
            $reviews[] = [
                'author_name' => "Reviewer {$i}",
                'rating' => 5,
                'text' => "Review text {$i}",
                'relative_time_description' => 'recently',
            ];
        }

        Http::fake([
            'maps.googleapis.com/*' => Http::response([
                'status' => 'OK',
                'result' => [
                    'rating' => 4.2,
                    'user_ratings_total' => 200,
                    'reviews' => $reviews,
                ],
            ], 200),
        ]);

        $result = (new GoogleReviewService)->getReviews($company);

        $this->assertTrue($result['available']);
        $this->assertCount(5, $result['reviews']);
        $this->assertSame('Reviewer 1', $result['reviews'][0]['author']);
        $this->assertSame('Reviewer 5', $result['reviews'][4]['author']);
    }

    public function test_cache_key_is_scoped_by_locale(): void
    {
        $company = Company::factory()->create(['google_place_id' => 'abc123']);

        Http::fake([
            'maps.googleapis.com/*' => Http::response([
                'status' => 'OK',
                'result' => ['rating' => 4.0, 'user_ratings_total' => 10, 'reviews' => []],
            ], 200),
        ]);

        App::setLocale('en');
        (new GoogleReviewService)->getReviews($company);

        App::setLocale('sv');
        (new GoogleReviewService)->getReviews($company);

        Http::assertSentCount(2);
    }

    public function test_api_key_is_redacted_from_logs_on_connection_failure(): void
    {
        config(['services.google_places.api_key' => 'super-secret-key']);

        $company = Company::factory()->create(['google_place_id' => 'abc123']);

        Http::fake(function () {
            throw new ConnectionException('cURL error 28: Failed to connect (key=super-secret-key)');
        });

        Log::shouldReceive('warning')
            ->once()
            ->withArgs(function (string $message, array $context) {
                return ! str_contains($context['reason'], 'super-secret-key')
                    && str_contains($context['reason'], '[REDACTED]');
            });

        $result = (new GoogleReviewService)->getReviews($company);

        $this->assertFalse($result['available']);
    }

    public function test_malformed_reviews_field_never_throws_and_degrades_to_an_empty_list(): void
    {
        $company = Company::factory()->create(['google_place_id' => 'abc123']);

        Http::fake([
            'maps.googleapis.com/*' => Http::response([
                'status' => 'OK',
                'result' => [
                    'rating' => 4.0,
                    'user_ratings_total' => 10,
                    'reviews' => 'not-an-array',
                ],
            ], 200),
        ]);

        $result = (new GoogleReviewService)->getReviews($company);

        $this->assertTrue($result['available']);
        $this->assertSame([], $result['reviews']);
    }

    public function test_malformed_reviews_field_still_goes_through_the_normal_cache_write_and_does_not_refetch(): void
    {
        $company = Company::factory()->create(['google_place_id' => 'abc123']);

        Http::fake([
            'maps.googleapis.com/*' => Http::response([
                'status' => 'OK',
                'result' => [
                    'rating' => 4.0,
                    'user_ratings_total' => 10,
                    'reviews' => 'not-an-array',
                ],
            ], 200),
        ]);

        (new GoogleReviewService)->getReviews($company);
        (new GoogleReviewService)->getReviews($company);

        // Before the fix, a malformed `reviews` field threw a TypeError inside fetch()
        // that escaped into getReviews()'s outer catch, which returns UNAVAILABLE
        // without ever reaching the Cache::put() call — so every call re-fetched live.
        Http::assertSentCount(1);
    }
}
