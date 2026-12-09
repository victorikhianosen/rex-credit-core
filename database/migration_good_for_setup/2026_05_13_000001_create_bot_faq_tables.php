<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('bot_faqs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable()->index();
            $table->string('category', 100)->nullable()->index();
            $table->text('question');
            $table->longText('answer');
            $table->json('alternative_questions')->nullable();
            $table->json('tags')->nullable();
            $table->string('status', 30)->default('draft')->index();
            $table->string('channel', 30)->default('both')->index();
            $table->unsignedSmallInteger('priority')->default(0)->index();
            $table->string('source_url', 1000)->nullable();
            $table->unsignedBigInteger('created_by_staff_id')->nullable()->index();
            $table->unsignedBigInteger('updated_by_staff_id')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('bot_faq_answer_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable()->index();
            $table->unsignedBigInteger('borrower_id')->nullable()->index();
            $table->unsignedBigInteger('bot_faq_id')->nullable()->index();
            $table->string('identifier', 100)->nullable()->index();
            $table->string('channel', 30)->default('whatsapp')->index();
            $table->text('question');
            $table->string('source', 30)->default('library')->index();
            $table->decimal('confidence', 5, 4)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bot_faq_answer_logs');
        Schema::dropIfExists('bot_faqs');
    }
};
