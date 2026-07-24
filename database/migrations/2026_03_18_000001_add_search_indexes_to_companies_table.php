<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            // Full-text index for fast company name search (replaces LIKE '%q%')
            if ($this->isMysql()) {
                $table->fullText('company_name', 'companies_company_name_fulltext');
            } else {
                $table->index('company_name', 'companies_company_name_fulltext');
            }

            // Industry filter (sni_code) — no index existed
            $table->index('sni_code', 'companies_sni_code_index');

            // Composite for the base active() scope: status='active' AND deleted_at IS NULL
            $table->index(['status', 'deleted_at'], 'companies_status_deleted_at_index');

            // Composite for prioritised() ORDER BY: is_premium DESC, priority_order ASC
            $table->index(['is_premium', 'priority_order'], 'companies_priority_index');
        });
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            if ($this->isMysql()) {
                $table->dropFullText('companies_company_name_fulltext');
            } else {
                $table->dropIndex('companies_company_name_fulltext');
            }
            $table->dropIndex('companies_sni_code_index');
            $table->dropIndex('companies_status_deleted_at_index');
            $table->dropIndex('companies_priority_index');
        });
    }

    private function isMysql(): bool
    {
        return Schema::getConnection()->getDriverName() === 'mysql';
    }
};
