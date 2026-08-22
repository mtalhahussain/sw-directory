<?php

namespace App\Services;

use App\Models\Company;
use Illuminate\Support\Facades\Cache;

/**
 * Precomputes every cache the public homepage (companies.index landing view)
 * reads, so a real visitor never triggers a cold full-table scan.
 *
 * The companies table is 800K+ rows with several TEXT columns, so any query
 * touching it without an index that fully covers the WHERE/GROUP/ORDER
 * clause costs 10-25s (confirmed via EXPLAIN — MySQL falls back to a
 * temp table + filesort). That's fine inside a background import job, never
 * on a request. Call refresh() right after an import completes.
 */
class HomepageCacheWarmer
{
    public const NEARBY_CITIES = [
        'Stockholm', 'Göteborg', 'Malmö', 'Uppsala', 'Västerås',
        'Örebro', 'Linköping', 'Helsingborg', 'Jönköping', 'Norrköping',
        'Lund', 'Umeå', 'Gävle', 'Borås', 'Sundsvall',
    ];

    /**
     * 'keyword' is the display/URL slug used in the "trade" query param.
     * 'match' is the list of substrings actually found in industry_classification
     * (a comma-separated Bolagsverket/UC.se category tag list, not the trade
     * names themselves — e.g. electricians are tagged "Elinstallationer", not
     * "Elektriker"). Always filter by 'match', never by 'keyword' directly.
     */
    public const POPULAR_TRADES = [
        ['keyword' => 'Elektriker',  'match' => ['Elinstallationer'],           'lang_key' => 'trade_electrician', 'icon' => 'bi-lightning-charge'],
        ['keyword' => 'Målare',      'match' => ['Måleriarbeten'],              'lang_key' => 'trade_painter',     'icon' => 'bi-brush'],
        ['keyword' => 'Rörmokare',   'match' => ['VVS-arbeten', 'Rörarbeten'],  'lang_key' => 'trade_plumber',     'icon' => 'bi-droplet'],
        ['keyword' => 'Bilverkstad', 'match' => ['Bilreparation'],              'lang_key' => 'trade_car_repair',  'icon' => 'bi-car-front'],
        ['keyword' => 'Frisör',      'match' => ['Frisör'],                     'lang_key' => 'trade_hairdresser', 'icon' => 'bi-scissors'],
        ['keyword' => 'Restaurang',  'match' => ['Restaurang'],                 'lang_key' => 'trade_restaurant',  'icon' => 'bi-cup-hot'],
        ['keyword' => 'Tandläkare',  'match' => ['Tandläkare'],                 'lang_key' => 'trade_dentist',     'icon' => 'bi-emoji-smile'],
        ['keyword' => 'Advokat',     'match' => ['Advokat'],                    'lang_key' => 'trade_lawyer',      'icon' => 'bi-briefcase'],
        ['keyword' => 'Flyttfirma',  'match' => ['Flytt'],                      'lang_key' => 'trade_moving',      'icon' => 'bi-truck'],
        ['keyword' => 'Redovisning', 'match' => ['Redovisning'],                'lang_key' => 'trade_accounting',  'icon' => 'bi-calculator'],
    ];

    /**
     * Looks up the 'match' substrings for a trade by its 'keyword' slug,
     * falling back to the keyword itself for ad-hoc/unlisted trades.
     */
    public static function matchTermsFor(string $keyword): array
    {
        $trade = collect(self::POPULAR_TRADES)->firstWhere('keyword', $keyword);

        return $trade['match'] ?? [$keyword];
    }

    public static function refresh(): void
    {
        Company::refreshHomepageCaches();

        foreach (self::NEARBY_CITIES as $city) {
            foreach (array_slice(self::POPULAR_TRADES, 0, 6) as $trade) {
                Cache::put(
                    "companies:nearby-count:{$city}:{$trade['keyword']}",
                    Company::active()->where('city', $city)
                        ->where(function ($sq) use ($trade) {
                            foreach ($trade['match'] as $term) {
                                $sq->orWhere('industry_classification', 'like', "%{$term}%");
                            }
                        })
                        ->count(),
                    Company::HOMEPAGE_CACHE_TTL
                );
            }
        }

        Cache::put(
            'companies:premium-ids',
            Company::active()->where('is_premium', true)->pluck('id'),
            600
        );
    }
}
