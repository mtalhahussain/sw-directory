<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('import_logs', function (Blueprint $table) {
            $table->id();

            $table->string('filename')->nullable();
            $table->string('source', 100)->nullable()->comment('bolagsverket, scb, manual, etc.');
            $table->string('import_type', 100)->nullable()->comment('companies, financials, etc.');
            $table->enum('status', ['pending', 'processing', 'completed', 'failed'])->default('pending');

            $table->unsignedInteger('records_total')->default(0);
            $table->unsignedInteger('records_imported')->default(0);
            $table->unsignedInteger('records_updated')->default(0);
            $table->unsignedInteger('records_skipped')->default(0);
            $table->unsignedInteger('records_failed')->default(0);

            $table->text('error_message')->nullable();
            $table->json('error_details')->nullable();
            $table->json('import_options')->nullable();

            $table->string('imported_by')->nullable()->comment('system or admin identifier');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();

            $table->timestamps();

            $table->index('status');
            $table->index('import_type');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('import_logs');
    }
};
