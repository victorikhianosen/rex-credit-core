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
        Schema::create('push_notification_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('sent_by_staff_id')->nullable();
            $table->string('title');
            $table->text('body');
            $table->string('type', 100)->default('general');
            $table->string('uri', 500)->nullable();
            $table->json('data')->nullable();
            $table->enum('target_type', ['user', 'broadcast'])->default('broadcast');
            $table->unsignedBigInteger('target_borrower_id')->nullable();
            $table->unsignedInteger('success_count')->default(0);
            $table->unsignedInteger('failure_count')->default(0);
            $table->timestamps();

            $table->index('company_id');
            $table->index(['company_id', 'created_at']);
            $table->index('target_borrower_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('push_notification_logs');
    }
};
