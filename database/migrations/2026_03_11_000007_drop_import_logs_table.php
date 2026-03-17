<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('import_logs');
    }

    public function down(): void
    {
        // Restore via 2026_03_01_000004_create_import_logs_table.php if needed
    }
};
