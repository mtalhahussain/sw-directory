<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();

            // Core identifiers
            $table->string('org_number', 20)->comment('Organisationsnummer');
            $table->string('slug')->unique();
            $table->string('company_name');
            $table->string('legal_form', 100)->nullable()->comment('AB, HB, EF, etc.');

            // Status
            $table->string('status', 50)->default('active')->comment('active, inactive, dissolved');
            $table->date('registered_date')->nullable();
            $table->date('deregistered_date')->nullable();

            // Address
            $table->string('street_address')->nullable();
            $table->string('postal_code', 10)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('county', 100)->nullable()->comment('Län');
            $table->string('municipality', 100)->nullable()->comment('Kommun');
            $table->string('country', 100)->default('Sverige');

            // Contact
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('website_url')->nullable();

            // Industry
            $table->string('industry_code', 20)->nullable()->comment('SNI-kod');
            $table->string('industry_description')->nullable();

            // Workforce & Financials snapshot
            $table->integer('number_of_employees')->nullable();
            $table->unsignedBigInteger('revenue')->nullable()->comment('Latest revenue SEK');

            // Content
            $table->text('description')->nullable();
            $table->longText('extended_description')->nullable();
            $table->string('logo_path')->nullable();

            // Directors / board (JSON array)
            $table->json('board_members')->nullable();
            $table->json('signatories')->nullable();

            // SEO
            $table->string('meta_title')->nullable();
            $table->string('meta_description')->nullable();

            // Premium / display control (admin-managed)
            $table->boolean('is_premium')->default(false);
            $table->boolean('premium_badge')->default(false);
            $table->boolean('is_highlighted')->default(false);
            $table->integer('priority_order')->default(0)->index();

            $table->timestamps();
            $table->softDeletes();

            // Indexes
            $table->index('org_number');
            $table->index('city');
            $table->index('county');
            $table->index('municipality');
            $table->index('industry_code');
            $table->index('status');
            $table->index(['is_premium', 'priority_order']);
          
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};
