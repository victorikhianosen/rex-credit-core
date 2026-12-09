<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::create('credit_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loan_application_id')->constrained()->onDelete('cascade');
            $table->decimal('credit_score', 5, 2);
            $table->string('risk_level'); // low, medium, high
            $table->json('rule_breakdown'); // detailed rules and score derivation
            $table->text('recommendation');
            $table->json('metadata'); // for any ML or API data
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('credit_scores');
    }
};
