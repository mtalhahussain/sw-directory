<?php

namespace App\Services;

use App\Models\Company;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class GoogleReviewService
{
    private const ENDPOINT = 'https://maps.googleapis.com/maps/api/place/details/json';

    private const MAX_REVIEWS = 5;

    private const FAILURE_CACHE_TTL = 600;

    private const UNAVAILABLE = [
        'available' => false,
        'rating' => null,
        'total_ratings' => null,
        'reviews' => [],
        'map_url' => null,
    ];

    public function getReviews(Company $company): array
    {
        $placeId = $company->google_place_id;

        if (blank($placeId)) {
            return self::UNAVAILABLE;
        }

        $cacheKey = "google_places:{$placeId}:".app()->getLocale();

        try {
            $cached = Cache::get($cacheKey);

            if (is_array($cached)) {
                return $cached;
            }

            $result = $this->fetch($company, $placeId);

            Cache::put($cacheKey, $result, $result['available']
                ? max(3600, (int) config('services.google_places.cache_ttl', 43200))
                : self::FAILURE_CACHE_TTL);

            return $result;
        } catch (Throwable $e) {
            $this->logFailure($company, $placeId, $this->redact($e->getMessage()));

            return self::UNAVAILABLE;
        }
    }

    private function fetch(Company $company, string $placeId): array
    {
        try {
            $response = Http::timeout(5)->get(self::ENDPOINT, [
                'place_id' => $placeId,
                'fields' => 'rating,user_ratings_total,reviews,url',
                'language' => app()->getLocale(),
                'key' => config('services.google_places.api_key'),
            ]);
        } catch (Throwable $e) {
            $this->logFailure($company, $placeId, $this->redact($e->getMessage()));

            return self::UNAVAILABLE;
        }

        $status = $response->json('status');

        if (! $response->successful() || $status !== 'OK') {
            $this->logFailure($company, $placeId, $status ?? "HTTP {$response->status()}");

            return self::UNAVAILABLE;
        }

        $result = $response->json('result', []);

        $reviews = $result['reviews'] ?? [];
        $reviews = is_array($reviews) ? $reviews : [];

        return [
            'available' => true,
            'rating' => $result['rating'] ?? null,
            'total_ratings' => $result['user_ratings_total'] ?? null,
            'map_url' => $result['url'] ?? null,
            'reviews' => array_map(
                fn (array $r) => [
                    'author' => $r['author_name'] ?? '',
                    'rating' => $r['rating'] ?? null,
                    'text' => $r['text'] ?? '',
                    'relative_time' => $r['relative_time_description'] ?? '',
                ],
                array_slice($reviews, 0, self::MAX_REVIEWS)
            ),
        ];
    }

    private function redact(string $message): string
    {
        $key = (string) config('services.google_places.api_key');

        return $key === '' ? $message : str_replace($key, '[REDACTED]', $message);
    }

    private function logFailure(Company $company, string $placeId, string $reason): void
    {
        Log::warning('GoogleReviewService: failed to fetch place details', [
            'company_id' => $company->id,
            'place_id' => $placeId,
            'reason' => $reason,
        ]);
    }
}
