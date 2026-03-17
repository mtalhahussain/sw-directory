<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Move financial data out of the `companies` table into `company_financials`.
 *
 * Changes:
 *   companies        – drop financial_start_year, financial_end_year, revenue,
 *                      net_result, employees, equity
 *   company_financials – replace fiscal_year / fiscal_year_end (old schema) with
 *                        period_start / period_end (DATE columns)
 *
 * Guards (Schema::hasColumn) make this idempotent and safe on a fresh migrate.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ── 1. Drop stale financial columns from companies ────────────────────
        Schema::table('companies', function (Blueprint $table) {
            $drop = array_filter(
                ['financial_start_year', 'financial_end_year', 'revenue', 'net_result', 'employees', 'equity'],
                fn ($col) => Schema::hasColumn('companies', $col)
            );

            if (! empty($drop)) {
                $table->dropColumn(array_values($drop));
            }
        });

        // ── 2. Ensure company_financials exists with the new period_start / period_end schema ─
        if (! Schema::hasTable('company_financials')) {
            // Table was dropped by the recreate_companies migration and never re-created.
            // Build it fresh using the new schema.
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

                // Ratios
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

            return;
        }

        // Table exists — migrate from old fiscal_year schema if necessary
        if (Schema::hasColumn('company_financials', 'fiscal_year')) {
            Schema::table('company_financials', function (Blueprint $table) {
                $table->dropUnique('company_financials_company_id_fiscal_year_unique');
                $table->dropIndex('company_financials_fiscal_year_index');
                $table->dropColumn(['fiscal_year', 'fiscal_year_end']);
            });
        }

        if (! Schema::hasColumn('company_financials', 'period_start')) {
            Schema::table('company_financials', function (Blueprint $table) {
                $table->date('period_start')->nullable()->after('company_id')
                      ->comment('Financial year start date');
                $table->date('period_end')->nullable()->after('period_start')
                      ->comment('Financial year end date');

                $table->unique(['company_id', 'period_start']);
                $table->index('period_start');
            });
        }
    }

    public function down(): void
    {
        // Re-add stale financial columns to companies
        Schema::table('companies', function (Blueprint $table) {
            $table->date('financial_start_year')->nullable();
            $table->date('financial_end_year')->nullable();
            $table->bigInteger('revenue')->nullable();
            $table->bigInteger('net_result')->nullable();
            $table->integer('employees')->nullable();
            $table->bigInteger('equity')->nullable();
        });

        // Revert company_financials
        if (Schema::hasColumn('company_financials', 'period_start')) {
            Schema::table('company_financials', function (Blueprint $table) {
                $table->dropUnique(['company_id', 'period_start']);
                $table->dropIndex(['period_start']);
                $table->dropColumn(['period_start', 'period_end']);
            });
        }

        if (! Schema::hasColumn('company_financials', 'fiscal_year')) {
            Schema::table('company_financials', function (Blueprint $table) {
                $table->smallInteger('fiscal_year')->after('company_id');
                $table->string('fiscal_year_end', 10)->nullable()->after('fiscal_year');

                $table->unique(['company_id', 'fiscal_year']);
                $table->index('fiscal_year');
            });
        }
    }
};
