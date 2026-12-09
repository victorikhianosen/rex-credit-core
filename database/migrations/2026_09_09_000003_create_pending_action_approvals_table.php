<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Maker–Checker (dual control) — see docs/maker-checker-plan.md §5.
 *
 * One row per checker decision on a pending_action. Unique (pending_action_id,
 * checker_id) enforces "one vote per checker"; separation-of-duty (checker !=
 * maker) is enforced in App\Services\Approvals\SeparationOfDuty.
 *
 * Shared banker2 DB between rexcore and rexmobileapp — hasTable() guarded.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pending_action_approvals')) {
            Schema::create('pending_action_approvals', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('pending_action_id');
                $table->unsignedBigInteger('checker_id');           // users.id
                $table->string('checker_name', 191)->nullable();
                $table->string('decision', 12);                     // approved|rejected
                $table->text('comment');
                $table->string('checker_role_snapshot', 100)->nullable();
                $table->timestamp('decided_at')->nullable();
                $table->timestamps();

                $table->unique(['pending_action_id', 'checker_id']);
                $table->index('pending_action_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pending_action_approvals');
    }
};
