<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('reserved_transfer_accounts')) {
            return;
        }

        Schema::create('reserved_transfer_accounts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable()->index();
            $table->unsignedBigInteger('savings_id')->nullable()->index();
            $table->unsignedBigInteger('terminal_id')->nullable()->index();
            $table->string('serial_no')->nullable()->index();
            $table->string('account_number')->index();
            $table->string('status', 20)->default('available')->index(); // available|reserved|expired|funded
            $table->string('invoice_id')->nullable()->index();
            $table->decimal('expected_amount', 15, 6)->nullable();
            $table->timestamp('reserved_at')->nullable()->index();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamp('funded_at')->nullable();
            $table->unsignedBigInteger('funded_transaction_id')->nullable()->index();
            $table->string('last_payment_reference')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'account_number'], 'rta_company_account_unique');
            $table->index(['company_id', 'status', 'expires_at'], 'rta_company_status_exp_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reserved_transfer_accounts');
    }
};

