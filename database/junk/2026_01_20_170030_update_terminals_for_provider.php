<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'mysql') {
            return;
        }

        if (!Schema::hasTable('terminals')) {
            return;
        }

        Schema::table('terminals', function (Blueprint $table) {
            if (!$this->indexExists('terminals', 'terminals_company_id_business_id_index')) {
                $table->index(['company_id', 'business_id']);
            }

            if (!$this->indexExists('terminals', 'terminals_savings_id_index')) {
                $table->index(['savings_id']);
            }
        });
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() !== 'mysql') {
            return;
        }

        if (!Schema::hasTable('terminals')) {
            return;
        }

        Schema::table('terminals', function (Blueprint $table) {
            if ($this->indexExists('terminals', 'terminals_savings_id_index')) {
                $table->dropIndex(['savings_id']);
            }

            if (Schema::hasColumn('terminals', 'provider_company_id')) {
                $table->dropColumn('provider_company_id');
            }
        });
    }

    private function indexExists(string $table, string $indexName): bool
    {
        $connection = Schema::getConnection();
        if ($connection->getDriverName() !== 'mysql') {
            return false;
        }

        $db = $connection->getDatabaseName();

        return $connection
            ->table('information_schema.statistics')
            ->where('table_schema', $db)
            ->where('table_name', $table)
            ->where('index_name', $indexName)
            ->exists();
    }
};
