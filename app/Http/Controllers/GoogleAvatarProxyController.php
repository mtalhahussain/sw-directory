<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class GoogleAvatarProxyController extends Controller
{
    // Only Google-hosted avatar/photo hosts are proxied (SSRF guard).
    private const ALLOWED_HOSTS = [
        'googleusercontent.com',
        'lh3.googleusercontent.com',
        'lh4.googleusercontent.com',
        'lh5.googleusercontent.com',
        'lh6.googleusercontent.com',
        'maps.googleapis.com',
    ];

    private const CACHE_TTL = 86400; // 24h

    public function show(Request $request)
    {
        $url = $request->query('u');

        if (! is_string($url) || ! $this->allowed($url)) {
            abort(404);
        }

        // Use the file cache store: the default (database) store cannot hold
        // binary image blobs (it rejects them as invalid string values).
        $store    = Cache::store('file');
        $cacheKey = 'google_avatar:' . sha1($url);
        $cached   = $store->get($cacheKey);

        if (is_array($cached)) {
            return response($cached['body'], 200, [
                'Content-Type'  => $cached['type'],
                'Cache-Control' => 'public, max-age=' . self::CACHE_TTL,
            ]);
        }

        // Fetched server-side with a plain UA so Google's browser-style abuse
        // throttling (429 on Sec-Fetch/Accept image headers) does not apply.
        $response = Http::timeout(5)
            ->withHeaders(['User-Agent' => 'Mozilla/5.0'])
            ->get($url);

        if (! $response->successful()) {
            abort(502);
        }

        $body = $response->body();
        $type = $response->header('Content-Type') ?: 'image/jpeg';

        $store->put($cacheKey, ['body' => $body, 'type' => $type], self::CACHE_TTL);

        return response($body, 200, [
            'Content-Type'  => $type,
            'Cache-Control' => 'public, max-age=' . self::CACHE_TTL,
        ]);
    }

    private function allowed(string $url): bool
    {
        $host = parse_url($url, PHP_URL_HOST);

        if (! is_string($host)) {
            return false;
        }

        $host = strtolower($host);

        return in_array($host, self::ALLOWED_HOSTS, true)
            || str_ends_with($host, '.googleusercontent.com');
    }
}
