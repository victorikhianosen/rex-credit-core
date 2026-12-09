<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ported verbatim from rexmobileapp's migration of the same name. rexcore's
 * App\Models\SavingsSubAccountTransaction and TerminalController read this
 * table, so a rexcore-only deployment needs it too. Shared-DB dedupe is by
 * filename via the `migrations` table; hasTable() guard is belt-and-braces.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('savings_sub_accounts_transactions')) {
            Schema::create('savings_sub_accounts_transactions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id');
                $table->unsignedBigInteger('sub_account_id');
                // Kept as a real column (not hardcoded) in case a future
                // reversal/dispute-adjustment path is added later — but no
                // debit-producing code path exists as of this migration.
                $table->string('direction')->default('credit');
                $table->decimal('amount', 20, 2);
                $table->decimal('total_received_after', 20, 2);
                $table->string('reference');
                $table->string('status')->default('successful');
                $table->string('transaction_type')->default('external-credit');
                $table->text('narration')->nullable();
                $table->unsignedBigInteger('savings_transaction_id')->nullable();
                $table->json('meta')->nullable();

                $table->timestamps();

                // A future reversal posts the same reference with the opposite
                // direction, not a new reference — hence the 3-column unique.
                $table->unique(['company_id', 'reference', 'direction'], 'ssat_company_reference_direction_unique');
                $table->index('sub_account_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('savings_sub_accounts_transactions');
    }
};
