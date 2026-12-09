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
        if (!Schema::hasTable('custom_field_values')) {
            return;
        }

        if (Schema::hasColumn('custom_field_values', 'user_id') && !Schema::hasColumn('custom_field_values', 'borrower_id')) {
            Schema::table('custom_field_values', function (Blueprint $table) {
                $table->renameColumn('user_id', 'borrower_id');
            });
        }
    }

    public function down()
    {
        if (!Schema::hasTable('custom_field_values')) {
            return;
        }

        if (Schema::hasColumn('custom_field_values', 'borrower_id') && !Schema::hasColumn('custom_field_values', 'user_id')) {
            Schema::table('custom_field_values', function (Blueprint $table) {
                $table->renameColumn('borrower_id', 'user_id');
            });
        }
    }
};
