<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('company_images');
        Schema::dropIfExists('company_financials');
        Schema::dropIfExists('companies');

        Schema::create('companies', function (Blueprint $table) {
            $table->id();

            $table->string('slug')->nullable()->unique();
            $table->string('company_name');
            $table->string('organization_number', 30)->nullable();
            $table->string('legal_form', 100)->nullable();
            $table->date('registration_date')->nullable();
            $table->string('status', 50)->default('active');

            // Address
            $table->string('address_geography')->nullable();
            $table->string('registered_address')->nullable();
            $table->string('street_address')->nullable();
            $table->string('postal_code', 15)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('county', 100)->nullable();

            // Industry
            $table->text('industry_classification')->nullable();
            $table->string('sni_code', 20)->nullable();
            $table->text('industry_description')->nullable();
            $table->text('business_activity')->nullable();

            // Management
            $table->text('management_roles')->nullable();
            $table->text('board_members')->nullable();
            $table->string('ceo')->nullable();
            $table->text('company_signatories')->nullable();
            $table->text('auditors')->nullable();

            $table->timestamps();

            // Indexes
            $table->index('organization_number');
            $table->index('company_name');
            $table->index('city');
            $table->index('status');

            $table->softDeletes();
        });

        // Re-create company_images (was dropped above)
        Schema::create('company_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();

            $table->string('image_path');
            $table->string('caption')->nullable();
            $table->string('alt_text')->nullable();
            $table->string('type', 50)->default('gallery')->comment('gallery, cover, logo');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_visible')->default(true);

            $table->timestamps();

            $table->index(['company_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_images');
        Schema::dropIfExists('companies');
    }
};
