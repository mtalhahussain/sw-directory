<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The homepage "browse by county" dropdown runs
 * SELECT DISTINCT county FROM companies WHERE status='active' AND deleted_at IS NULL ORDER BY county.
 *
 * With status/deleted_at matching virtually every row, MySQL can't satisfy the
 * WHERE clause and the DISTINCT/ORDER BY from a single existing index, so it
 * falls back to a full table scan + filesort (~20s on 800K+ rows). A covering
 * composite index containing all three columns lets it resolve the whole
 * query from the index alone (~0.5s), without ever touching the base rows.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->index(['status', 'deleted_at', 'county'], 'companies_dropdown_county_idx');
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropIndex('companies_dropdown_county_idx');
        });
    }
};
