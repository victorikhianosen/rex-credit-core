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
        Schema::table('treasury_bills', function (Blueprint $table) {
            $table->string('owner')->after('id'); // Adjust column position
            $table->unsignedBigInteger('owner_id')->nullable()->after('owner');

            // If owner_id references the borrowers table
            $table->foreign('owner_id')->references('id')->on('borrowers')->onDelete('set null');
        });
    }

    public function down()
    {
        Schema::table('treasury_bills', function (Blueprint $table) {
            $table->dropForeign(['owner_id']); // Drop foreign key first
            $table->dropColumn(['owner', 'owner_id']);
        });
    }
};
