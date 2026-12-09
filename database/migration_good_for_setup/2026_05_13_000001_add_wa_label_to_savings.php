<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('savings') && ! Schema::hasColumn('savings', 'wa_label')) {
            Schema::table('savings', function (Blueprint $table) {
                $table->string('wa_label', 60)->nullable()->after('bank_name')
                    ->comment('Short conversational label for WhatsApp (e.g. personal, tribearc, usd wallet)');
            });
        }

        // Back-fill sensible defaults for existing rows:
        // - Single NGN account per borrower → label = "personal"
        // - Business accounts (business_id set) → label = account_type or "business"
        // - Foreign-currency accounts → label = lowercased currency code
        if (Schema::hasColumn('savings', 'wa_label')) {
            // Currency accounts (non-NGN, non-null)
            DB::statement("
                UPDATE savings
                SET wa_label = LOWER(currency)
                WHERE wa_label IS NULL
                  AND currency IS NOT NULL
                  AND currency NOT IN ('NGN', '')
                  AND deleted_at IS NULL
            ");

            // Business accounts
            DB::statement("
                UPDATE savings
                SET wa_label = COALESCE(
                    NULLIF(TRIM(account_type), ''),
                    'business'
                )
                WHERE wa_label IS NULL
                  AND business_id IS NOT NULL
                  AND (currency = 'NGN' OR currency IS NULL)
                  AND deleted_at IS NULL
            ");

            // Remaining NGN accounts — each borrower's first one gets 'personal'
            DB::statement("
                UPDATE savings s
                INNER JOIN (
                    SELECT MIN(id) AS min_id
                    FROM savings
                    WHERE wa_label IS NULL
                      AND (currency = 'NGN' OR currency IS NULL)
                      AND deleted_at IS NULL
                    GROUP BY borrower_id
                ) first_row ON s.id = first_row.min_id
                SET s.wa_label = 'personal'
                WHERE s.wa_label IS NULL
            ");
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('savings', 'wa_label')) {
            Schema::table('savings', function (Blueprint $table) {
                $table->dropColumn('wa_label');
            });
        }
    }
};
