<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        // Add slug column if it doesn't exist (may already exist from original migration)
        if (! Schema::hasColumn('companies', 'slug')) {
            Schema::table('companies', function (Blueprint $table) {
                $table->string('slug')->nullable()->unique()->after('id');
            });
        }

        // Back-fill slugs for any existing rows
        \DB::table('companies')->orderBy('id')->lazyById()->each(function ($row) {
            $base = Str::slug($row->company_name ?? 'company');
            $suffix = preg_replace('/\D/', '', $row->organization_number ?? '');
            $slug = $suffix ? $base . '-' . $suffix : $base;

            // Ensure uniqueness by appending the ID if needed
            $exists = \DB::table('companies')
                ->where('slug', $slug)
                ->where('id', '!=', $row->id)
                ->exists();

            if ($exists) {
                $slug .= '-' . $row->id;
            }

            \DB::table('companies')->where('id', $row->id)->update(['slug' => $slug]);
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn('slug');
        });
    }
};
