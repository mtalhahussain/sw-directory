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
    public const NEARBY_CITIES = ['Stockholm', 'Göteborg', 'Malmö', 'Uppsala', 'Örebro', 'Västerås'];

    public const POPULAR_TRADES = [
        ['keyword' => 'Elektriker',  'lang_key' => 'trade_electrician', 'icon' => 'bi-lightning-charge'],
        ['keyword' => 'Målare',      'lang_key' => 'trade_painter',     'icon' => 'bi-brush'],
        ['keyword' => 'Rörmokare',   'lang_key' => 'trade_plumber',     'icon' => 'bi-droplet'],
        ['keyword' => 'Bilverkstad', 'lang_key' => 'trade_car_repair',  'icon' => 'bi-car-front'],
        ['keyword' => 'Frisör',      'lang_key' => 'trade_hairdresser', 'icon' => 'bi-scissors'],
        ['keyword' => 'Restaurang',  'lang_key' => 'trade_restaurant',  'icon' => 'bi-cup-hot'],
        ['keyword' => 'Tandläkare',  'lang_key' => 'trade_dentist',     'icon' => 'bi-emoji-smile'],
        ['keyword' => 'Advokat',     'lang_key' => 'trade_lawyer',      'icon' => 'bi-briefcase'],
        ['keyword' => 'Flyttfirma',  'lang_key' => 'trade_moving',      'icon' => 'bi-truck'],
        ['keyword' => 'Redovisning', 'lang_key' => 'trade_accounting',  'icon' => 'bi-calculator'],
    ];

    public static function refresh(): void
    {
        Company::refreshHomepageCaches();

        foreach (self::NEARBY_CITIES as $city) {
            foreach (array_slice(self::POPULAR_TRADES, 0, 6) as $trade) {
                Cache::put(
                    "companies:nearby-count:{$city}:{$trade['keyword']}",
                    Company::active()->where('city', $city)
                        ->where('industry_classification', 'like', "%{$trade['keyword']}%")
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
