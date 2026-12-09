<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateNotificationsTable extends Migration
{
    public function up()
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable'); // notifiable_type, notifiable_id
            $table->json('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            // Custom fields
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('borrower_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();

            $table->index('company_id');
            $table->index('borrower_id');
            $table->index('branch_id');
        });
    }

    public function down()
    {
        Schema::dropIfExists('notifications');
    }
}