<?php

namespace App\Http\Controllers;

use App\Models\Page;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function index(): Response
    {
        $entries = collect([
            ['loc' => route('companies.index'), 'lastmod' => now()],
        ])->concat(
            Page::published()->get()->map(fn (Page $page) => [
                'loc'     => route('pages.show', $page->slug),
                'lastmod' => $page->updated_at,
            ])
        );

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        foreach ($entries as $entry) {
            $xml .= '  <url>' . "\n";
            $xml .= '    <loc>' . e($entry['loc']) . '</loc>' . "\n";
            if ($entry['lastmod']) {
                $xml .= '    <lastmod>' . $entry['lastmod']->toAtomString() . '</lastmod>' . "\n";
            }
            $xml .= '  </url>' . "\n";
        }

        $xml .= '</urlset>';

        return response($xml, 200)->header('Content-Type', 'application/xml');
    }
}
