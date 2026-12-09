<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('baas_webhook_events')) {
            // Every delivery BaaS makes, kept as received. (event, reference) is unique so a
            // redelivery of the same thing is recognised and never posts twice.
            Schema::create('baas_webhook_events', function (Blueprint $table) {
                $table->id();
                $table->string('event', 64);
                $table->string('reference', 191);
                $table->string('status', 16)->default('received'); // received | processed | ignored | failed
                $table->string('note', 500)->nullable();
                $table->json('payload');
                $table->unsignedInteger('deliveries')->default(1);
                $table->timestamp('processed_at')->nullable();
                $table->timestamps();

                $table->unique(['event', 'reference']);
                $table->index('status');
            });
        }

        if (! Schema::hasTable('baas_reconciliation_runs')) {
            Schema::create('baas_reconciliation_runs', function (Blueprint $table) {
                $table->id();
                $table->string('kind', 16);                 // movements | parity
                $table->timestamp('started_at');
                $table->timestamp('finished_at')->nullable();
                $table->unsignedInteger('checked')->default(0);
                $table->unsignedInteger('problems')->default(0);
                $table->json('report')->nullable();
                $table->timestamps();

                $table->index(['kind', 'started_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('baas_reconciliation_runs');
        Schema::dropIfExists('baas_webhook_events');
    }
};
