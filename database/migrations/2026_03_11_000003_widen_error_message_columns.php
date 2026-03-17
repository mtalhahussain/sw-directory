<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('imports', function (Blueprint $table) {
            $table->mediumText('error_message')->nullable()->change();
        });

        Schema::table('import_logs', function (Blueprint $table) {
            $table->mediumText('error_message')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('imports', function (Blueprint $table) {
            $table->text('error_message')->nullable()->change();
        });

        Schema::table('import_logs', function (Blueprint $table) {
            $table->text('error_message')->nullable()->change();
        });
    }
};
