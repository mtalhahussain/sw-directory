<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Admin company index now supports filtering by premium_badge / is_highlighted
 * (see CompanyController::index()) — these columns had no index, so filtering
 * to the small "badge"/"featured" subset out of 800K+ rows forced a full scan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->index('premium_badge', 'companies_premium_badge_index');
            $table->index('is_highlighted', 'companies_is_highlighted_index');
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropIndex('companies_premium_badge_index');
            $table->dropIndex('companies_is_highlighted_index');
        });
    }
};
