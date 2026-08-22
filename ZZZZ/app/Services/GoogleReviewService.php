<?php

namespace App\Services;

use App\Models\Company;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class GoogleReviewService
{
    private const ENDPOINT = 'https://places.googleapis.com/v1/places';

    private const MAX_REVIEWS = 5;

    private const FAILURE_CACHE_TTL = 600;

    // Places API (New) field mask — sub-fields listed explicitly so Google
    // returns the full review objects rather than only their default fields.
    private const FIELDS = [
        'rating',
        'userRatingCount',
        'googleMapsUri',
        'reviews',
        'reviews.rating',
        'reviews.text',
        'reviews.originalText',
        'reviews.authorAttribution',
        'reviews.relativePublishTimeDescription',
        'reviews.publishTime',
    ];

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
            $response = Http::timeout(5)
                ->withHeaders([
                    'X-Goog-Api-Key' => config('services.google_places.api_key'),
                    'X-Goog-FieldMask' => implode(',', self::FIELDS),
                ])
                ->get(self::ENDPOINT . '/' . $placeId, [
                    'languageCode' => app()->getLocale(),
                ]);
        } catch (Throwable $e) {
            $this->logFailure($company, $placeId, $this->redact($e->getMessage()));

            return self::UNAVAILABLE;
        }

        // Places API (New) reports failures via a non-2xx status and a standard
        // Google error envelope ({ "error": { "message": ..., "status": ... } }),
        // not a top-level "status": "OK" field like the legacy endpoint did.
        if (! $response->successful()) {
            $reason = $response->json('error.message') ?? "HTTP {$response->status()}";
            $this->logFailure($company, $placeId, $reason);

            return self::UNAVAILABLE;
        }

        $result = $response->json();

        $reviews = $result['reviews'] ?? [];
        $reviews = is_array($reviews) ? $reviews : [];

        return [
            'available' => true,
            'rating' => $result['rating'] ?? null,
            'total_ratings' => $result['userRatingCount'] ?? null,
            'map_url' => $result['googleMapsUri'] ?? null,
            'reviews' => array_map(
                fn (array $r) => [
                    'author' => $r['authorAttribution']['displayName'] ?? '',
                    'photo' => $r['authorAttribution']['photoUri'] ?? null,
                    'rating' => $r['rating'] ?? null,
                    'text' => $r['text']['text'] ?? '',
                    'relative_time' => $r['relativePublishTimeDescription'] ?? '',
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
