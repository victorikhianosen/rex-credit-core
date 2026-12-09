<?php

namespace Database\Seeders;

use App\Models\Staff;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/** Local/staging dev login: admin@rexcredit.com / 12345678, with the Super Admin role. */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $companyId = (int) env('REXCREDIT_COMPANY_ID', 7);

        $roleId = DB::table('roles')
            ->where('company_id', $companyId)
            ->where('role_name', 'Super Admin')
            ->value('id');

        if (! $roleId) {
            $this->command?->warn('No Super Admin role found for company ' . $companyId . '; skipping AdminUserSeeder.');
            return;
        }

        $user = User::withTrashed()->updateOrCreate(
            ['email' => 'admin@rexcredit.com'],
            [
                'first_name' => 'Admin',
                'last_name' => 'User',
                'company_id' => $companyId,
                'branch_id' => DB::table('roles')->where('id', $roleId)->value('branch_id'),
                'password' => Hash::make('12345678'),
                'status' => 'active',
                'role' => 'admin',
                'verified' => 1,
                'email_verified_at' => now(),
                'deleted_at' => null,
            ],
        );

        Staff::withTrashed()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'company_id' => $companyId,
                'branch_id' => $user->branch_id,
                'first_name' => 'Admin',
                'last_name' => 'User',
                'email' => 'admin@rexcredit.local',
                'role_id' => $roleId,
                'deleted_at' => null,
            ],
        );
    }
}
