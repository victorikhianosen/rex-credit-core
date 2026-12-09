<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('security_questions')) {
            Schema::create('security_questions', function (Blueprint $table) {
                $table->id();
                $table->string('question');
                $table->boolean('is_active')->default(true);
                $table->unsignedBigInteger('company_id')->nullable();
                $table->timestamps();

                $table->index(['company_id']);
            });
        }

        if (!Schema::hasTable('borrower_security_questions')) {
            Schema::create('borrower_security_questions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('borrower_id');
                $table->unsignedBigInteger('question_id');
                $table->string('answer_hash');
                $table->timestamps();

                $table->unique(['borrower_id', 'question_id'], 'borrower_question_unique');
                $table->index(['borrower_id']);

                $table->foreign('borrower_id')
                    ->references('id')
                    ->on('borrowers')
                    ->onDelete('cascade');

                $table->foreign('question_id')
                    ->references('id')
                    ->on('security_questions')
                    ->onDelete('cascade');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('borrower_security_questions')) {
            Schema::dropIfExists('borrower_security_questions');
        }

        if (Schema::hasTable('security_questions')) {
            Schema::dropIfExists('security_questions');
        }
    }
};
