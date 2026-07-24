<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_socials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->string('platform', 20); // facebook, instagram, linkedin, google
            $table->string('url')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'platform']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_socials');
    }
};
