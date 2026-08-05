<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * CompanyController::similarCompanies() runs an exact-match WHERE on
 * industry_classification on every single profile page view (uncached),
 * e.g. WHERE status='active' AND deleted_at IS NULL AND industry_classification = '...'.
 *
 * An earlier migration (2026_03_19_011919) tried to index this column but
 * silently never took effect — industry_classification is TEXT, and MySQL
 * rejects a plain index on a TEXT/BLOB column without an explicit key
 * length (error 1170). With no usable index, this query fell back to a
 * full scan of ~400K wide rows: 1.6-14.5s per profile page load (confirmed
 * via EXPLAIN and timing). A prefix-length index fixes exact-match lookups
 * like this one (unlike the leading-wildcard LIKE queries elsewhere, which
 * no index — prefix or not — can ever satisfy).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'mysql') {
            Schema::table('companies', function (Blueprint $table) {
                $table->index(['status', 'deleted_at', 'industry_classification'], 'companies_similar_lookup_idx');
            });
            return;
        }

        DB::statement('ALTER TABLE companies ADD INDEX companies_similar_lookup_idx (status, deleted_at, industry_classification(191))');
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropIndex('companies_similar_lookup_idx');
        });
    }
};
