<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add premium / listing-enhancement columns to the companies table.
 *
 *  is_premium          – mark company as premium
 *  premium_badge       – show the premium badge on listing
 *  is_highlighted      – visually highlight the listing
 *  priority_order      – lower number = higher in search results (0 = default)
 *  logo_path           – relative path inside the public storage disk
 *  description         – short description (max ~1 000 chars)
 *  extended_description– long description shown only for premium companies
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            // Display / premium flags
            $table->boolean('is_premium')->default(false)->after('status');
            $table->boolean('premium_badge')->default(false)->after('is_premium');
            $table->boolean('is_highlighted')->default(false)->after('premium_badge');
            $table->unsignedSmallInteger('priority_order')->default(0)->after('is_highlighted');

            // Media
            $table->string('logo_path')->nullable()->after('priority_order');

            // Content
            $table->text('description')->nullable()->after('logo_path');
            $table->text('extended_description')->nullable()->after('description');

            // Indexes for search/sort
            $table->index('is_premium');
            $table->index('priority_order');
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropIndex(['is_premium']);
            $table->dropIndex(['priority_order']);
            $table->dropColumn([
                'is_premium', 'premium_badge', 'is_highlighted', 'priority_order',
                'logo_path', 'description', 'extended_description',
            ]);
        });
    }
};
