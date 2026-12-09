<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bot_conversations', function (Blueprint $table) {
            $table->string('workflow', 50)->nullable()->after('channel');
            $table->unsignedSmallInteger('workflow_version')->nullable()->after('workflow');
            $table->timestamp('confirmed_at')->nullable()->after('workflow_version');
            $table->timestamp('completed_at')->nullable()->after('confirmed_at');
            $table->timestamp('failed_at')->nullable()->after('completed_at');
            $table->text('failed_reason')->nullable()->after('failed_at');
        });
    }

    public function down(): void
    {
        Schema::table('bot_conversations', function (Blueprint $table) {
            $table->dropColumn(['workflow', 'workflow_version', 'confirmed_at', 'completed_at', 'failed_at', 'failed_reason']);
        });
    }
};
