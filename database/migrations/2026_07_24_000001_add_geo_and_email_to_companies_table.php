<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->decimal('latitude', 10, 7)->nullable()->after('address_geography');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            $table->string('email')->nullable()->after('website_url');

            $table->index(['latitude', 'longitude'], 'companies_lat_long_index');
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropIndex('companies_lat_long_index');
            $table->dropColumn(['latitude', 'longitude', 'email']);
        });
    }
};
