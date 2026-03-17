<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * - Add postal_code_formatted  (human-readable "725 91")
 * - Add sni_description        (text after the SNI code number)
 * - Re-type financial_start_year / financial_end_year → DATE
 * - Re-type revenue / net_result / equity → BIGINT, employees → INT
 * - Add UNIQUE index on organization_number so upsert de-duplication works
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {

            // ── New columns ───────────────────────────────────────────────────
            if (!Schema::hasColumn('companies', 'postal_code_formatted')) {
                $table->string('postal_code_formatted', 15)->nullable()->after('postal_code');
            }

            if (!Schema::hasColumn('companies', 'sni_description')) {
                $table->text('sni_description')->nullable()->after('sni_code');
            }

            // ── Fix financial date columns ────────────────────────────────────
            if (Schema::hasColumn('companies', 'financial_start_year')) {
                $table->date('financial_start_year')->nullable()->change();
            }

            if (Schema::hasColumn('companies', 'financial_end_year')) {
                $table->date('financial_end_year')->nullable()->change();
            }

            // ── Fix numeric financial columns ─────────────────────────────────
            if (Schema::hasColumn('companies', 'revenue')) {
                $table->bigInteger('revenue')->nullable()->change();
            }

            if (Schema::hasColumn('companies', 'net_result')) {
                $table->bigInteger('net_result')->nullable()->change();
            }

            if (Schema::hasColumn('companies', 'employees')) {
                $table->integer('employees')->nullable()->change();
            }

            if (Schema::hasColumn('companies', 'equity')) {
                $table->bigInteger('equity')->nullable()->change();
            }

            // ── Unique index ──────────────────────────────────────────────────
            if (Schema::hasColumn('companies', 'organization_number')) {
                $table->dropIndex(['organization_number']);
                $table->unique('organization_number', 'companies_organization_number_unique');
            }

        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn(['postal_code_formatted', 'sni_description']);
            $table->string('financial_start_year', 10)->nullable()->change();
            $table->string('financial_end_year', 10)->nullable()->change();
            $table->string('revenue')->nullable()->change();
            $table->string('net_result')->nullable()->change();
            $table->string('employees')->nullable()->change();
            $table->string('equity')->nullable()->change();
            $table->dropUnique('companies_organization_number_unique');
            $table->index('organization_number');
        });
    }
};
