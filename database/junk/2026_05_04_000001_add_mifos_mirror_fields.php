<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('borrowers')) {
            Schema::table('borrowers', function (Blueprint $table) {
                if (!Schema::hasColumn('borrowers', 'mifos_client_id')) {
                    $table->string('mifos_client_id')->nullable()->after('unique_number')->index();
                }

                if (!Schema::hasColumn('borrowers', 'mifos_last_synced_at')) {
                    $table->timestamp('mifos_last_synced_at')->nullable()->after('mifos_client_id');
                }
            });
        }

        if (Schema::hasTable('savings')) {
            Schema::table('savings', function (Blueprint $table) {
                if (!Schema::hasColumn('savings', 'mifos_savings_account_id')) {
                    $table->string('mifos_savings_account_id')->nullable()->after('account_number')->index();
                }

                if (!Schema::hasColumn('savings', 'mifos_last_synced_at')) {
                    $table->timestamp('mifos_last_synced_at')->nullable()->after('mifos_savings_account_id');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('savings')) {
            Schema::table('savings', function (Blueprint $table) {
                if (Schema::hasColumn('savings', 'mifos_savings_account_id')) {
                    $table->dropColumn('mifos_savings_account_id');
                }

                if (Schema::hasColumn('savings', 'mifos_last_synced_at')) {
                    $table->dropColumn('mifos_last_synced_at');
                }
            });
        }

        if (Schema::hasTable('borrowers')) {
            Schema::table('borrowers', function (Blueprint $table) {
                if (Schema::hasColumn('borrowers', 'mifos_client_id')) {
                    $table->dropColumn('mifos_client_id');
                }

                if (Schema::hasColumn('borrowers', 'mifos_last_synced_at')) {
                    $table->dropColumn('mifos_last_synced_at');
                }
            });
        }
    }
};
