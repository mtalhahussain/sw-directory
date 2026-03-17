<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Drop the UNIQUE constraint on (company_id, period_start) in company_financials.
 * Also drops the UNIQUE constraint on companies.slug.
 *
 * Deduplication is now handled in application code before INSERT, so the DB
 * unique indexes are no longer needed and only cause false-positive constraint
 * violations when the same data appears in multiple import chunks.
 * Plain indexes are kept for query performance.
 */
return new class extends Migration
{
    public function up(): void
    {
        // MySQL requires the FK to be dropped before its backing index can be changed.
        Schema::table('company_financials', function (Blueprint $table) {
            $table->dropForeign('company_financials_company_id_foreign');
            $table->dropUnique('company_financials_company_id_period_start_unique');
            // Plain composite index satisfies the FK requirement
            $table->index(['company_id', 'period_start'], 'company_financials_company_id_period_start_index');
            $table->foreign('company_id', 'company_financials_company_id_foreign')
                ->references('id')->on('companies')->onDelete('cascade');
        });

        // Drop unique on slug — duplicates are resolved in app code
        Schema::table('companies', function (Blueprint $table) {
            $table->dropUnique('companies_slug_unique');
            $table->index('slug', 'companies_slug_index');
        });
    }

    public function down(): void
    {
        Schema::table('company_financials', function (Blueprint $table) {
            $table->dropForeign('company_financials_company_id_foreign');
            $table->dropIndex('company_financials_company_id_period_start_index');
            $table->unique(['company_id', 'period_start'], 'company_financials_company_id_period_start_unique');
            $table->foreign('company_id', 'company_financials_company_id_foreign')
                ->references('id')->on('companies')->onDelete('cascade');
        });

        Schema::table('companies', function (Blueprint $table) {
            $indexes = collect(\Schema::getIndexes('companies'))->pluck('name');
            if ($indexes->contains('companies_slug_index')) {
                $table->dropIndex('companies_slug_index');
            }
            if (! $indexes->contains('companies_slug_unique')) {
                $table->unique('slug', 'companies_slug_unique');
            }
        });
    }
};
