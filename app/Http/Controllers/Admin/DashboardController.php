<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Import;
use App\Models\Page;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        // ── Fast single-query aggregates on companies ─────────────────────────
        $companyAgg = DB::selectOne("
            SELECT
                COUNT(*)                                         AS total,
                SUM(deleted_at IS NULL AND status = 'active')    AS active,
                SUM(deleted_at IS NOT NULL)                      AS archived
            FROM companies
        ");
        $totalCompanies    = (int) ($companyAgg->total    ?? 0);
        $activeCompanies   = (int) ($companyAgg->active   ?? 0);
        $archivedCompanies = (int) ($companyAgg->archived ?? 0);

        // ── Simple counts ─────────────────────────────────────────────────────
        $totalFinancials = (int) DB::selectOne(
            "SELECT COUNT(*) AS cnt FROM company_financials"
        )->cnt;

        $totalPages   = Page::count();
        $totalImports = Import::count();

        // ── Companies added per month — last 6 months, indexed by YYYY-MM ────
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
        $companiesByMonth = collect($rows)->pluck('cnt', 'month');

        // ── Top 5 counties ────────────────────────────────────────────────────
        $topCounties = DB::table('companies')
            ->select('county', DB::raw('COUNT(*) as count'))
            ->whereNotNull('county')->where('county', '!=', '')
            ->whereNull('deleted_at')
            ->groupBy('county')
            ->orderByDesc('count')
            ->limit(5)
            ->pluck('count', 'county');

        // ── Top 5 cities ──────────────────────────────────────────────────────
        $topCities = DB::table('companies')
            ->select('city', DB::raw('COUNT(*) as count'))
            ->whereNotNull('city')->where('city', '!=', '')
            ->whereNull('deleted_at')
            ->groupBy('city')
            ->orderByDesc('count')
            ->limit(5)
            ->pluck('count', 'city');

        // ── Import status counts (single query) ───────────────────────────────
        $importAgg = DB::selectOne("
            SELECT
                SUM(status = 'completed')                        AS completed,
                SUM(status = 'failed')                           AS failed,
                SUM(status IN ('processing','pending'))          AS processing
            FROM imports
        ");
        $importStats = [
            'completed'  => (int) ($importAgg->completed  ?? 0),
            'failed'     => (int) ($importAgg->failed     ?? 0),
            'processing' => (int) ($importAgg->processing ?? 0),
        ];

        $recentImports   = Import::latest()->take(5)->get();
        $recentCompanies = Company::latest()->take(8)->get();

        return view('admin.dashboard', compact(
            'totalCompanies', 'activeCompanies', 'archivedCompanies',
            'totalFinancials', 'totalPages', 'totalImports',
            'companiesByMonth', 'topCounties', 'topCities',
            'importStats', 'recentImports', 'recentCompanies'
        ));
    }
}
