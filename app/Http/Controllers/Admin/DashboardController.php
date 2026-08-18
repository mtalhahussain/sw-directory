<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Import;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        // ── Cached aggregates (heavy — run on 957K rows) ──────────────────────
        // TTL 5 min: stale data is acceptable; saves seconds on every page load.

        [$totalCompanies, $activeCompanies, $archivedCompanies] =
            Cache::remember('dash:company_agg', 300, function () {
                $row = DB::selectOne("
                    SELECT
                        COUNT(*)                                        AS total,
                        SUM(deleted_at IS NULL AND status = 'active')   AS active,
                        SUM(deleted_at IS NOT NULL)                     AS archived
                    FROM companies
                ");
                return [(int)($row->total ?? 0), (int)($row->active ?? 0), (int)($row->archived ?? 0)];
            });

        $totalFinancials = Cache::remember('dash:fin_count', 600, fn() =>
            (int) DB::selectOne("SELECT COUNT(*) AS cnt FROM company_financials")->cnt
        );

        // ── Companies added per month — last 6 months ─────────────────────────
        $companiesByMonth = Cache::remember('dash:by_month', 300, function () {
            $rows = DB::select("
                SELECT DATE_FORMAT(created_at, '%b %Y') AS month,
                       DATE_FORMAT(created_at, '%Y-%m') AS sort_key,
                       COUNT(*) AS cnt
                FROM   companies
                WHERE  created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                  AND  deleted_at IS NULL
                GROUP  BY month, sort_key
                ORDER  BY sort_key
            ");
            return collect($rows)->pluck('cnt', 'month');
        });

        // ── Top 5 counties ────────────────────────────────────────────────────
        $topCounties = Cache::remember('dash:top_counties', 300, function () {
            return DB::table('companies')
                ->select('county', DB::raw('COUNT(*) as count'))
                ->whereNotNull('county')->where('county', '!=', '')
                ->whereNull('deleted_at')
                ->groupBy('county')
                ->orderByDesc('count')
                ->limit(5)
                ->pluck('count', 'county');
        });

        // ── Import status counts ──────────────────────────────────────────────
        $importStats = Cache::remember('dash:import_agg', 120, function () {
            $row = DB::selectOne("
                SELECT
                    SUM(status = 'completed')               AS completed,
                    SUM(status = 'failed')                  AS failed,
                    SUM(status IN ('processing','pending'))  AS processing
                FROM imports
            ");
            return [
                'completed'  => (int) ($row->completed  ?? 0),
                'failed'     => (int) ($row->failed     ?? 0),
                'processing' => (int) ($row->processing ?? 0),
            ];
        });

        // ── Live (small tables, no caching needed) ────────────────────────────
        $recentImports   = Import::latest()->take(5)->get();
        $recentCompanies = Company::query()
            ->whereNotNull('slug')
            ->where('slug', '!=', '')
            ->latest()
            ->take(8)
            ->get();

        return view('admin.dashboard', compact(
            'totalCompanies', 'activeCompanies', 'archivedCompanies',
            'totalFinancials',
            'companiesByMonth', 'topCounties',
            'importStats', 'recentImports', 'recentCompanies'
        ));
    }
}
