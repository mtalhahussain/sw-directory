<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            // Needed for soft-delete filtering (WHERE deleted_at IS NULL)
            $table->index('deleted_at');

            // Needed for GROUP BY county on dashboard
            $table->index('county');
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropIndex(['deleted_at']);
            $table->dropIndex(['county']);
        });
    }
};
