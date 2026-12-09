<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        if (Schema::hasTable('fixed_deposits') && !Schema::hasColumn('fixed_deposits', 'owner')) {
            Schema::table('fixed_deposits', function (Blueprint $table) {
                $table->enum('owner', ['bank', 'customer'])->after('id');
            });
        }
    }

    public function down()
    {
        if (Schema::hasTable('treasury_bills')) {
            $this->dropForeignIfExists('treasury_bills', 'treasury_bills_user_id_foreign');
            if (Schema::hasColumn('treasury_bills', 'user_id')) {
                Schema::table('treasury_bills', function (Blueprint $table) {
                    $table->dropColumn('user_id');
                });
            }
        }

        if (Schema::hasTable('fixed_deposits')) {
            $this->dropForeignIfExists('fixed_deposits', 'fixed_deposits_owner_id_foreign');
            $columns = array_filter([
                Schema::hasColumn('fixed_deposits', 'owner') ? 'owner' : null,
                Schema::hasColumn('fixed_deposits', 'owner_id') ? 'owner_id' : null,
            ]);
            if (!empty($columns)) {
                Schema::table('fixed_deposits', function (Blueprint $table) use ($columns) {
                    $table->dropColumn($columns);
                });
            }
        }
    }

    private function dropForeignIfExists(string $table, string $constraint): void
    {
        $connection = Schema::getConnection();
        $database = $connection->getDatabaseName();
        $exists = $connection->table('information_schema.table_constraints')
            ->where('constraint_schema', $database)
            ->where('table_name', $table)
            ->where('constraint_name', $constraint)
            ->where('constraint_type', 'FOREIGN KEY')
            ->exists();

        if ($exists) {
            $connection->statement("ALTER TABLE `{$table}` DROP FOREIGN KEY `{$constraint}`");
        }
    }
};
