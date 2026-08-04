<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Drops the internal review system's table — a deliberate, spec-approved removal
 * (see docs/superpowers/plans/2026-08-03-google-reviews-premium.md), not an accident.
 * Any existing company_reviews rows are permanently destroyed on `up()`.
 * `down()` restores the schema only — it does NOT recover deleted data.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('company_reviews');
    }

    public function down(): void
    {
        Schema::create('company_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('author_name');
            $table->unsignedTinyInteger('rating'); // 1-5
            $table->text('comment');
            $table->boolean('is_approved')->default(false);
            $table->timestamps();

            $table->index(['company_id', 'is_approved']);
        });
    }
};
