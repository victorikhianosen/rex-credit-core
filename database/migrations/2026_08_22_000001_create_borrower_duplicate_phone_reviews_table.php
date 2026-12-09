<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tracks which duplicate-phone groups (see the borrowers.phone cleanup effort)
     * a staff member has already reviewed, so the duplicate-phones admin tool can
     * hide resolved groups on repeat visits instead of re-showing all 377 every time.
     */
    public function up(): void
    {
        if (! Schema::hasTable('borrower_duplicate_phone_reviews')) {
            Schema::create('borrower_duplicate_phone_reviews', function (Blueprint $table) {
                $table->id();
                $table->string('phone', 191)->unique();
                $table->unsignedBigInteger('reviewed_by_staff_id')->nullable();
                $table->string('reviewed_by_name')->nullable();
                $table->text('note')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('borrower_duplicate_phone_reviews');
    }
};
