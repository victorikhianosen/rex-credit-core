<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateEventsTable extends Migration
{
    public function up()
    {
        // Schema::create('events', function (Blueprint $table) {
        //     $table->id();
        //     $table->unsignedBigInteger('email_account_id');
        //     $table->string('event_title');
        //     $table->date('event_from_date');
        //     $table->time('event_from_time');
        //     $table->date('event_to_date')->nullable();
        //     $table->time('event_to_time')->nullable();
        //     $table->string('event_timezone');
        //     $table->string('event_location')->nullable();
        //     $table->text('event_description')->nullable();
        //     $table->text('event_invite_guests')->nullable();
        //     $table->string('event_notification')->nullable();
        //     $table->timestamps();

         
        // });
    }

    public function down()
    {
        Schema::dropIfExists('events');
    }
}
