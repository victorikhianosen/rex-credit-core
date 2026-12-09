<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Permission to reveal a borrower's latest OTP on the KYC review page.
 * Data-only and idempotent. Does NOT grant it to any role — attach it to the
 * support role(s) that should be able to read OTPs out to customers.
 */
return new class extends Migration
{
    private array $row = ['name' => 'Borrowers', 'description' => 'Borrowers — Reveal Latest OTP', 'value' => 'borrowers_view_otp'];

    public function up(): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }

        DB::table('permissions')->updateOrInsert(
            ['value' => $this->row['value']],
            $this->row + ['created_at' => now(), 'updated_at' => now()]
        );
    }

    public function down(): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }

        if (Schema::hasTable('role_permissions')) {
            DB::table('role_permissions')
                ->whereIn('permission_id', DB::table('permissions')->where('value', $this->row['value'])->pluck('id'))
                ->delete();
        }

        DB::table('permissions')->where('value', $this->row['value'])->delete();
    }
};
