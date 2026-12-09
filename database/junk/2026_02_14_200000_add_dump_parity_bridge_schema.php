<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->createMissingTables();
        $this->addMissingColumns();
        $this->handleRenameCompatibility();
    }

    public function down(): void
    {
        $this->dropAddedColumns();

        Schema::dropIfExists('cache_locks');
        Schema::dropIfExists('cache');
        Schema::dropIfExists('job_batches');
        Schema::dropIfExists('approvals');
        Schema::dropIfExists('countries');
        Schema::dropIfExists('states');
        Schema::dropIfExists('events');
        Schema::dropIfExists('log_trails');
        Schema::dropIfExists('placements');
        Schema::dropIfExists('custom_fields_value');
    }

    private function createMissingTables(): void
    {
        if (!Schema::hasTable('approvals')) {
            Schema::create('approvals', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('loan_application_id');
                $table->unsignedBigInteger('user_id');
                $table->string('staff_name')->nullable();
                $table->text('remark')->nullable();
                $table->dateTime('datetime');
                $table->string('in_charge');
                $table->integer('tenor');
                $table->decimal('amount', 15, 2);
                $table->enum('status', ['in_progress', 'update_required', 'pending', 'approved', 'rejected'])->default('pending');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('countries')) {
            Schema::create('countries', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('phone_code');
                $table->string('currency');
                $table->string('currency_name');
                $table->string('nationality');
                $table->string('code');
                $table->string('codex');
                $table->string('flag');
                $table->string('latitude');
                $table->string('longitude');
                $table->unsignedBigInteger('continent_id');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('states')) {
            Schema::create('states', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('country_id');
                $table->string('country_code');
                $table->string('country_name');
                $table->string('name');
                $table->string('latitude');
                $table->string('longitude');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('events')) {
            Schema::create('events', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->nullable();
                $table->unsignedBigInteger('branch_id')->nullable();
                $table->unsignedBigInteger('email_account_id');
                $table->string('event_title');
                $table->date('event_from_date');
                $table->time('event_from_time');
                $table->date('event_to_date')->nullable();
                $table->time('event_to_time')->nullable();
                $table->string('event_timezone');
                $table->string('event_location')->nullable();
                $table->text('event_description')->nullable();
                $table->text('event_invite_guests')->nullable();
                $table->string('event_notification')->nullable();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('log_trails')) {
            Schema::create('log_trails', function (Blueprint $table) {
                $table->increments('id');
                $table->unsignedBigInteger('user_id')->nullable();
                $table->longText('payload')->nullable();
                $table->string('url')->nullable();
                $table->longText('response')->nullable();
                $table->string('type')->nullable();
                $table->string('status')->nullable();
                $table->timestamp('created_at')->nullable();
                $table->timestamp('updated_at')->nullable();
            });
        }

        if (!Schema::hasTable('placements')) {
            Schema::create('placements', function (Blueprint $table) {
                $table->id();
                $table->decimal('amount', 15, 2);
                $table->unsignedBigInteger('bank_gl');
                $table->unsignedBigInteger('placement_gl');
                $table->string('description');
                $table->enum('status', ['pending', 'placed', 'matured', 'cancelled'])->default('pending');
                $table->date('placement_date')->nullable();
                $table->date('maturity_date')->nullable();
                $table->decimal('interest_rate', 5, 2)->nullable();
                $table->string('placement_reference')->nullable();
                $table->unsignedBigInteger('branch_id')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('custom_fields_value')) {
            Schema::create('custom_fields_value', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('custom_fields_id');
                $table->unsignedBigInteger('borrower_id');
                $table->string('value');
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('cache')) {
            Schema::create('cache', function (Blueprint $table) {
                $table->string('key')->primary();
                $table->mediumText('value');
                $table->integer('expiration');
            });
        }

        if (!Schema::hasTable('cache_locks')) {
            Schema::create('cache_locks', function (Blueprint $table) {
                $table->string('key')->primary();
                $table->string('owner');
                $table->integer('expiration');
            });
        }

        if (!Schema::hasTable('job_batches')) {
            Schema::create('job_batches', function (Blueprint $table) {
                $table->string('id')->primary();
                $table->string('name');
                $table->integer('total_jobs');
                $table->integer('pending_jobs');
                $table->integer('failed_jobs');
                $table->longText('failed_job_ids');
                $table->mediumText('options')->nullable();
                $table->integer('cancelled_at')->nullable();
                $table->integer('created_at');
                $table->integer('finished_at')->nullable();
            });
        }
    }

    private function addMissingColumns(): void
    {
        $this->addColumns('assets', [
            'depreciation_value_over_time' => "ALTER TABLE `assets` ADD COLUMN `depreciation_value_over_time` varchar(255) NULL AFTER `original_value`",
        ]);

        $this->addColumns('billings', [
            'user_id' => "ALTER TABLE `billings` ADD COLUMN `user_id` bigint unsigned NOT NULL AFTER `id`",
            'plan_id' => "ALTER TABLE `billings` ADD COLUMN `plan_id` bigint unsigned NOT NULL AFTER `user_id`",
            'expiry_date' => "ALTER TABLE `billings` ADD COLUMN `expiry_date` date NOT NULL AFTER `plan_id`",
            'amount_paid' => "ALTER TABLE `billings` ADD COLUMN `amount_paid` decimal(8,2) NOT NULL DEFAULT 0.00 AFTER `expiry_date`",
            'payment_status' => "ALTER TABLE `billings` ADD COLUMN `payment_status` varchar(255) NOT NULL DEFAULT 'pending' AFTER `amount_paid`",
        ]);

        $this->addColumns('borrowers', [
            'borrower_parent_id' => "ALTER TABLE `borrowers` ADD COLUMN `borrower_parent_id` int NULL AFTER `id`",
            'category_name' => "ALTER TABLE `borrowers` ADD COLUMN `category_name` varchar(255) NULL AFTER `borrower_parent_id`",
            'two_fa_enabled' => "ALTER TABLE `borrowers` ADD COLUMN `two_fa_enabled` tinyint(1) NOT NULL DEFAULT 0 AFTER `notification_preferences`",
            'two_fa_code' => "ALTER TABLE `borrowers` ADD COLUMN `two_fa_code` varchar(255) NULL AFTER `two_fa_enabled`",
            'two_fa_expires_at' => "ALTER TABLE `borrowers` ADD COLUMN `two_fa_expires_at` timestamp NULL AFTER `two_fa_code`",
            'show_account_balance' => "ALTER TABLE `borrowers` ADD COLUMN `show_account_balance` tinyint(1) NOT NULL DEFAULT 1 AFTER `two_fa_expires_at`",
            'allow_notification' => "ALTER TABLE `borrowers` ADD COLUMN `allow_notification` tinyint(1) NOT NULL DEFAULT 1 AFTER `show_account_balance`",
            'updates_notification' => "ALTER TABLE `borrowers` ADD COLUMN `updates_notification` tinyint(1) NOT NULL DEFAULT 1 AFTER `allow_notification`",
            'balance_changes_notification' => "ALTER TABLE `borrowers` ADD COLUMN `balance_changes_notification` tinyint(1) NOT NULL DEFAULT 1 AFTER `updates_notification`",
            'timezone' => "ALTER TABLE `borrowers` ADD COLUMN `timezone` varchar(255) NULL AFTER `balance_changes_notification`",
            'stripe_customer_id' => "ALTER TABLE `borrowers` ADD COLUMN `stripe_customer_id` varchar(255) NULL AFTER `timezone`",
        ]);

        $this->addColumns('business_applications', [
            'number_of_terminals' => "ALTER TABLE `business_applications` ADD COLUMN `number_of_terminals` int NULL AFTER `terminal_serial_nos`",
        ]);

        $this->addColumns('companies', [
            'user_id' => "ALTER TABLE `companies` ADD COLUMN `user_id` int NOT NULL DEFAULT 0 AFTER `company_type`",
        ]);

        $this->addColumns('fixed_deposits', [
            'owner_id' => "ALTER TABLE `fixed_deposits` ADD COLUMN `owner_id` bigint unsigned NULL AFTER `branch_id`",
        ]);

        $this->addColumns('loan_applications', [
            'customer_details' => "ALTER TABLE `loan_applications` ADD COLUMN `customer_details` varchar(255) NULL AFTER `first_repayment_date`",
            'officer_name' => "ALTER TABLE `loan_applications` ADD COLUMN `officer_name` varchar(255) NULL AFTER `account_officer_code`",
            'borrower_id' => "ALTER TABLE `loan_applications` ADD COLUMN `borrower_id` bigint unsigned NULL AFTER `status`",
            'savings_id' => "ALTER TABLE `loan_applications` ADD COLUMN `savings_id` bigint unsigned NULL AFTER `borrower_id`",
            'loan_id' => "ALTER TABLE `loan_applications` ADD COLUMN `loan_id` bigint unsigned NULL AFTER `savings_id`",
            'credit_approval' => "ALTER TABLE `loan_applications` ADD COLUMN `credit_approval` varchar(255) NULL AFTER `loan_id`",
            'audit_approval' => "ALTER TABLE `loan_applications` ADD COLUMN `audit_approval` varchar(255) NULL AFTER `credit_approval`",
            'manager_approval' => "ALTER TABLE `loan_applications` ADD COLUMN `manager_approval` varchar(255) NULL AFTER `audit_approval`",
        ]);

        $this->addColumns('loan_fees', [
            'created_at' => "ALTER TABLE `loan_fees` ADD COLUMN `created_at` timestamp NULL",
            'updated_at' => "ALTER TABLE `loan_fees` ADD COLUMN `updated_at` timestamp NULL",
        ]);

        $this->addColumns('loan_products', [
            'branch_ids' => "ALTER TABLE `loan_products` ADD COLUMN `branch_ids` varchar(255) NULL AFTER `allow_group_loans`",
            'after_maturity_recurring_period_payment_scheme_id' => "ALTER TABLE `loan_products` ADD COLUMN `after_maturity_recurring_period_payment_scheme_id` varchar(255) NULL AFTER `manual_loan_approval`",
        ]);

        $this->addColumns('loans', [
            'borrower_id' => "ALTER TABLE `loans` ADD COLUMN `borrower_id` int NOT NULL DEFAULT 0 AFTER `application_id`",
            'bank_account_type' => "ALTER TABLE `loans` ADD COLUMN `bank_account_type` varchar(255) NULL AFTER `interest_start_date`",
            'branch_id' => "ALTER TABLE `loans` ADD COLUMN `branch_id` int NULL AFTER `company_id`",
        ]);

        $this->addColumns('password_reset_tokens', [
            'verified' => "ALTER TABLE `password_reset_tokens` ADD COLUMN `verified` varchar(255) NOT NULL DEFAULT 'pending' AFTER `token`",
            'updated_at' => "ALTER TABLE `password_reset_tokens` ADD COLUMN `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER `created_at`",
        ]);

        $this->addColumns('plans', [
            'duration' => "ALTER TABLE `plans` ADD COLUMN `duration` varchar(50) NULL AFTER `plan_amount`",
        ]);

        $this->addColumns('repayments', [
            'branch_id' => "ALTER TABLE `repayments` ADD COLUMN `branch_id` int NULL AFTER `company_id`",
        ]);

        $this->addColumns('savings', [
            'bridge_id' => "ALTER TABLE `savings` ADD COLUMN `bridge_id` varchar(255) NULL AFTER `idempotency_key`",
        ]);

        $this->addColumns('savings_products', [
            'developer_fee_percent' => "ALTER TABLE `savings_products` ADD COLUMN `developer_fee_percent` decimal(5,2) NOT NULL DEFAULT 0.00 AFTER `product_name`",
        ]);

        $this->addColumns('savings_transactions', [
            'rates' => "ALTER TABLE `savings_transactions` ADD COLUMN `rates` decimal(15,6) NULL AFTER `receipt`",
            'currency' => "ALTER TABLE `savings_transactions` ADD COLUMN `currency` varchar(10) NULL AFTER `rates`",
            'external_tx_id' => "ALTER TABLE `savings_transactions` ADD COLUMN `external_tx_id` varchar(255) NULL AFTER `currency`",
            'external_response' => "ALTER TABLE `savings_transactions` ADD COLUMN `external_response` longtext NULL AFTER `external_tx_id`",
            'comment' => "ALTER TABLE `savings_transactions` ADD COLUMN `comment` text NULL AFTER `external_response`",
            'provider' => "ALTER TABLE `savings_transactions` ADD COLUMN `provider` varchar(255) NULL AFTER `deleted_at`",
            'category' => "ALTER TABLE `savings_transactions` ADD COLUMN `category` varchar(255) NULL DEFAULT 'fund_received' AFTER `provider`",
            'details' => "ALTER TABLE `savings_transactions` ADD COLUMN `details` text NULL AFTER `category`",
            'treasury_transfer_details' => "ALTER TABLE `savings_transactions` ADD COLUMN `treasury_transfer_details` varchar(255) NULL AFTER `details`",
            'currency_pair' => "ALTER TABLE `savings_transactions` ADD COLUMN `currency_pair` varchar(255) NULL AFTER `treasury_transfer_details`",
        ]);

        $this->addColumns('schedules', [
            'amount_paid' => "ALTER TABLE `schedules` ADD COLUMN `amount_paid` decimal(10,2) NULL AFTER `due_amount`",
        ]);

        $this->addColumns('staffs', [
            'user_id' => "ALTER TABLE `staffs` ADD COLUMN `user_id` int NULL AFTER `id`",
            'province' => "ALTER TABLE `staffs` ADD COLUMN `province` varchar(255) NULL AFTER `country`",
            'timezone' => "ALTER TABLE `staffs` ADD COLUMN `timezone` varchar(255) NULL AFTER `locale`",
        ]);

        $this->addColumns('terminals', [
            'terminal_tag' => "ALTER TABLE `terminals` ADD COLUMN `terminal_tag` varchar(255) NULL AFTER `serial_no`",
        ]);

        $this->addColumns('treasury_bills', [
            'gl_configuration' => "ALTER TABLE `treasury_bills` ADD COLUMN `gl_configuration` json NULL AFTER `owner_id`",
            'user_id' => "ALTER TABLE `treasury_bills` ADD COLUMN `user_id` bigint unsigned NULL AFTER `updated_at`",
        ]);
    }

    private function handleRenameCompatibility(): void
    {
        if (Schema::hasTable('fixed_deposits')) {
            $hasDays = Schema::hasColumn('fixed_deposits', 'duration_days');
            $hasMonths = Schema::hasColumn('fixed_deposits', 'duration_months');

            if ($hasMonths && !$hasDays) {
                DB::statement("ALTER TABLE `fixed_deposits` ADD COLUMN `duration_days` int NULL");
                DB::statement("UPDATE `fixed_deposits` SET `duration_days` = `duration_months` WHERE `duration_days` IS NULL");
            }
        }
    }

    private function addColumns(string $table, array $columnSql): void
    {
        if (!Schema::hasTable($table)) {
            return;
        }

        foreach ($columnSql as $column => $sql) {
            if (!Schema::hasColumn($table, $column)) {
                try {
                    DB::statement($sql);
                } catch (\Throwable $e) {
                    $fallback = preg_replace('/\\s+AFTER\\s+`[^`]+`/i', '', $sql);
                    if ($fallback !== null && $fallback !== $sql) {
                        DB::statement($fallback);
                    } else {
                        throw $e;
                    }
                }
            }
        }
    }

    private function dropAddedColumns(): void
    {
        $drops = [
            'assets' => ['depreciation_value_over_time'],
            'billings' => ['user_id', 'plan_id', 'expiry_date', 'amount_paid', 'payment_status'],
            'borrowers' => ['borrower_parent_id', 'category_name', 'two_fa_enabled', 'two_fa_code', 'two_fa_expires_at', 'show_account_balance', 'allow_notification', 'updates_notification', 'balance_changes_notification', 'timezone', 'stripe_customer_id'],
            'business_applications' => ['number_of_terminals'],
            'companies' => ['user_id'],
            'fixed_deposits' => ['owner_id'],
            'loan_applications' => ['customer_details', 'officer_name', 'borrower_id', 'savings_id', 'loan_id', 'credit_approval', 'audit_approval', 'manager_approval'],
            'loan_fees' => ['created_at', 'updated_at'],
            'loan_products' => ['branch_ids', 'after_maturity_recurring_period_payment_scheme_id'],
            'loans' => ['borrower_id', 'bank_account_type', 'branch_id'],
            'password_reset_tokens' => ['verified', 'updated_at'],
            'plans' => ['duration'],
            'repayments' => ['branch_id'],
            'savings' => ['bridge_id'],
            'savings_products' => ['developer_fee_percent'],
            'savings_transactions' => ['rates', 'currency', 'external_tx_id', 'external_response', 'comment', 'provider', 'category', 'details', 'treasury_transfer_details', 'currency_pair'],
            'schedules' => ['amount_paid'],
            'staffs' => ['user_id', 'province', 'timezone'],
            'terminals' => ['terminal_tag'],
            'treasury_bills' => ['gl_configuration', 'user_id'],
        ];

        foreach ($drops as $table => $columns) {
            if (!Schema::hasTable($table)) {
                continue;
            }

            $existing = [];
            foreach ($columns as $col) {
                if (Schema::hasColumn($table, $col)) {
                    $existing[] = $col;
                }
            }

            if (!empty($existing)) {
                Schema::table($table, function (Blueprint $table) use ($existing) {
                    $table->dropColumn($existing);
                });
            }
        }
    }
};
