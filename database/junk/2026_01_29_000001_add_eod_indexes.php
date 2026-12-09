<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        // Use prefix indexes on TEXT columns and guard against duplicates.
        if (!$this->indexExists('interest_accruals', 'idx_interest_accruals_link_date')) {
            DB::statement('CREATE INDEX idx_interest_accruals_link_date ON interest_accruals (link_type(32), link_id, last_accrual_date)');
        }
        if (!$this->indexExists('interest_accruals_details', 'idx_interest_accruals_details_link_date')) {
            DB::statement('CREATE INDEX idx_interest_accruals_details_link_date ON interest_accruals_details (link_type(32), link_id, accrual_date)');
        }

        if (!$this->indexExists('savings', 'idx_savings_company_status')) {
            DB::statement('CREATE INDEX idx_savings_company_status ON savings (company_id, status(32))');
        }

        if (!$this->indexExists('loans', 'idx_loans_company_status_maturity')) {
            Schema::table('loans', function (Blueprint $table) {
                $table->index(['company_id', 'loan_status_name', 'maturity_date'], 'idx_loans_company_status_maturity');
            });
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        if ($this->indexExists('interest_accruals', 'idx_interest_accruals_link_date')) {
            DB::statement('DROP INDEX idx_interest_accruals_link_date ON interest_accruals');
        }
        if ($this->indexExists('interest_accruals_details', 'idx_interest_accruals_details_link_date')) {
            DB::statement('DROP INDEX idx_interest_accruals_details_link_date ON interest_accruals_details');
        }

        if ($this->indexExists('savings', 'idx_savings_company_status')) {
            DB::statement('DROP INDEX idx_savings_company_status ON savings');
        }

        if ($this->indexExists('loans', 'idx_loans_company_status_maturity')) {
            Schema::table('loans', function (Blueprint $table) {
                $table->dropIndex('idx_loans_company_status_maturity');
            });
        }
    }

    private function indexExists(string $table, string $index): bool
    {
        if (DB::getDriverName() !== 'mysql') {
            return false;
        }

        $result = DB::selectOne(
            "SELECT 1 FROM information_schema.STATISTICS WHERE table_schema = DATABASE() AND table_name = ? AND index_name = ? LIMIT 1",
            [$table, $index]
        );

        return $result !== null;
    }
};
