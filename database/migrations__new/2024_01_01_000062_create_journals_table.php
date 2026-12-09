<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (!Schema::hasTable('journals')) {
            Schema::create('journals', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('posted_by_user_id')->nullable();
            $table->string('posted_by_name', 191)->nullable();
            $table->bigInteger('coa_id')->nullable();
            $table->string('narration');
            $table->date('journal_date');
            $table->text('description')->nullable();
            $table->string('type');
            $table->unsignedBigInteger('borrower_id')->nullable();
            $table->unsignedBigInteger('terminal_id')->nullable();
            $table->decimal('tax_rate', 8, 2)->nullable();
            $table->decimal('debit_amount', 15, 2)->nullable();
            $table->decimal('credit_amount', 15, 2)->nullable();
            $table->decimal('balance_after', 15, 2)->nullable();
            $table->string('status')->nullable();
            $table->string('batch_ref')->nullable();
            $table->string('link_type')->nullable();
            $table->unsignedBigInteger('link_id')->nullable();
            $table->timestamps();
            $table->softDeletes();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('journals');
    }
};
