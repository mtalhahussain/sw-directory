<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Drop the UNIQUE constraint on companies.organization_number.
 *
 * Deduplication is now handled by company_name, so the unique index on
 * organization_number would cause false-positive Integrity Constraint
 * violations when multiple rows share the same org number (or it is NULL).
 * A plain index is kept for query performance.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            // Drop unique, keep as regular index
            $table->dropUnique('companies_organization_number_unique');
            $table->index('organization_number', 'companies_organization_number_index');
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropIndex('companies_organization_number_index');
            $table->unique('organization_number', 'companies_organization_number_unique');
        });
    }
};
