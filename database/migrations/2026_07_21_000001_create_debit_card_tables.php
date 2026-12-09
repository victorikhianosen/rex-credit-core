<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('debit_card_requests')) {
            Schema::create('debit_card_requests', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('borrower_id');
                $table->unsignedBigInteger('savings_id');
                $table->unsignedBigInteger('company_id');
                $table->unsignedBigInteger('branch_id');
                $table->string('card_type');                     // VIRTUAL | PHYSICAL
                $table->string('card_product_code')->nullable();
                $table->string('name_on_card');
                $table->string('address')->nullable();
                $table->string('city')->nullable();
                $table->string('state')->nullable();
                $table->string('delivery_type')->nullable();     // PICKUP | DELIVERY
                $table->string('delivery_phone')->nullable();
                $table->decimal('issuance_fee', 12, 2)->default(1000.00);
                $table->string('fee_journal_ref')->nullable();   // batch_ref of the savings debit posting
                $table->string('status')->default('PENDING');   // PENDING | APPROVED | DISPATCHED | DELIVERED | REJECTED
                $table->json('current_stage')->nullable();       // ordered tracking stages
                $table->text('rejection_reason')->nullable();
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->timestamp('dispatched_at')->nullable();
                $table->timestamp('delivered_at')->nullable();
                $table->boolean('is_replacement')->default(false);
                $table->unsignedBigInteger('replaced_card_id')->nullable(); // FK to debit_cards.id
                $table->timestamps();

                $table->index('borrower_id');
                $table->index('savings_id');
                $table->index('status');
                $table->index('company_id');
            });
        }

        if (!Schema::hasTable('debit_cards')) {
            Schema::create('debit_cards', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('borrower_id');
                $table->unsignedBigInteger('savings_id');
                $table->unsignedBigInteger('card_request_id');
                $table->unsignedBigInteger('company_id');
                $table->string('providus_card_id')->nullable();
                $table->string('card_token_ref')->nullable();
                $table->string('masked_pan')->nullable();
                $table->text('pan_encrypted')->nullable();       // full PAN, encrypted via SafeEncrypted
                $table->date('expiry_date')->nullable();
                $table->string('name_on_card');
                $table->string('card_type');                     // VIRTUAL | PHYSICAL
                $table->string('card_product_code')->nullable();
                $table->string('card_status')->default('PENDING_ACTIVATION'); // PENDING_ACTIVATION | ACTIVE | FROZEN | BLOCKED
                $table->boolean('force_pin_change')->default(true);
                $table->unsignedBigInteger('linked_by')->nullable();
                $table->timestamp('linked_at')->nullable();
                $table->timestamp('activated_at')->nullable();
                $table->timestamp('blocked_at')->nullable();
                $table->timestamps();

                $table->index('borrower_id');
                $table->index('savings_id');
                $table->index('card_request_id');
                $table->index('card_status');
                $table->index('company_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('debit_cards');
        Schema::dropIfExists('debit_card_requests');
    }
};
