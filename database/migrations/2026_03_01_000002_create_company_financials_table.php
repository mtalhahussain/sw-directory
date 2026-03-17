<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_financials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();

            $table->date('period_start')->nullable()->comment('Financial year start date');
            $table->date('period_end')->nullable()->comment('Financial year end date');

            // Income statement (SEK)
            $table->bigInteger('net_revenue')->nullable()->comment('Nettoomsättning');
            $table->bigInteger('gross_profit')->nullable()->comment('Bruttoresultat');
            $table->bigInteger('operating_profit')->nullable()->comment('Rörelseresultat EBIT');
            $table->bigInteger('profit_before_tax')->nullable()->comment('Resultat före skatt');
            $table->bigInteger('net_profit')->nullable()->comment('Årets resultat');

            // Balance sheet (SEK)
            $table->bigInteger('total_assets')->nullable()->comment('Summa tillgångar');
            $table->bigInteger('total_equity')->nullable()->comment('Eget kapital');
            $table->bigInteger('total_liabilities')->nullable()->comment('Skulder');
            $table->bigInteger('current_assets')->nullable();
            $table->bigInteger('non_current_assets')->nullable();
            $table->bigInteger('current_liabilities')->nullable();
            $table->bigInteger('non_current_liabilities')->nullable();

            // Workforce
            $table->integer('number_of_employees')->nullable();

            // Ratios (stored as decimal for precision)
            $table->decimal('return_on_equity', 8, 2)->nullable()->comment('Räntabilitet EK %');
            $table->decimal('profit_margin', 8, 2)->nullable()->comment('Vinstmarginal %');
            $table->decimal('equity_ratio', 8, 2)->nullable()->comment('Soliditet %');

            // Source metadata
            $table->string('data_source', 100)->nullable();
            $table->date('reported_date')->nullable();

            $table->timestamps();

            $table->unique(['company_id', 'period_start']);
            $table->index('period_start');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_financials');
    }
};
