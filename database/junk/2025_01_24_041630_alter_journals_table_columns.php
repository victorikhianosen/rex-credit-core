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
        if (!Schema::hasTable('journals') || config('database.default') === 'sqlite') {
            return;
        }

        Schema::table('journals', function (Blueprint $table) {
            if (Schema::hasColumn('journals', 'bank_account_id')) {
                $table->bigInteger('bank_account_id')->unsigned()->nullable()->change();
            }
            if (Schema::hasColumn('journals', 'tax_rate')) {
                $table->decimal('tax_rate', 8, 2)->nullable()->change();
            }
            if (Schema::hasColumn('journals', 'debit_amount')) {
                $table->decimal('debit_amount', 10, 2)->nullable()->change();
            }
            if (Schema::hasColumn('journals', 'credit_amount')) {
                $table->decimal('credit_amount', 10, 2)->nullable()->change();
            }
            if (Schema::hasColumn('journals', 'status')) {
                $table->string('status', 255)->nullable()->charset('utf8mb4')->collation('utf8mb4_unicode_ci')->change();
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (!Schema::hasTable('journals') || config('database.default') === 'sqlite') {
            return;
        }

        Schema::table('journals', function (Blueprint $table) {
            if (Schema::hasColumn('journals', 'bank_account_id')) {
                $table->bigInteger('bank_account_id')->unsigned()->nullable(false)->change();
            }
            if (Schema::hasColumn('journals', 'tax_rate')) {
                $table->decimal('tax_rate', 8, 2)->nullable(false)->change();
            }
            if (Schema::hasColumn('journals', 'debit_amount')) {
                $table->decimal('debit_amount', 10, 2)->nullable(false)->change();
            }
            if (Schema::hasColumn('journals', 'credit_amount')) {
                $table->decimal('credit_amount', 10, 2)->nullable(false)->change();
            }
            if (Schema::hasColumn('journals', 'status')) {
                $table->string('status', 255)->nullable(false)->charset('utf8')->collation('utf8_general_ci')->change();
            }
        });
    }
};
