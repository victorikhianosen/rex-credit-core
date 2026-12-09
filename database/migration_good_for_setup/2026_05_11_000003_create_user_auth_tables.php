<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        $this->down();
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->unsignedBigInteger('user_id')->default(0);
            $table->string('business_name')->nullable();
            $table->string('email')->nullable();
            $table->string('onesignal_id')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('remember_token', 100)->nullable();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('reset_token')->nullable();
            $table->boolean('terms')->nullable();
            $table->boolean('verified')->nullable();
            $table->string('verification_token')->nullable();
            $table->boolean('two_factors_auth')->default(0);
            $table->string('status')->default('active');
            $table->nullableTimestamps();
            $table->softDeletes();
        });

        Schema::create('staffs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('branches')->nullable();
            $table->string('payroll_branch_id')->nullable();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('email');
            $table->string('gender')->nullable();
            $table->string('country')->nullable();
            $table->string('mobile')->nullable();
            $table->date('dob')->nullable();
            $table->text('address')->nullable();
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('zipcode')->nullable();
            $table->string('phone')->nullable();
            $table->string('skype')->nullable();
            $table->string('picture')->nullable();
            $table->unsignedBigInteger('role_id');
            $table->unsignedBigInteger('user_id');
            $table->string('province')->nullable();
            $table->string('timezone')->nullable();
            $table->nullableTimestamps();
            $table->softDeletes();
        });

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('role_name');
            $table->string('permissions');
            $table->nullableTimestamps();
            $table->softDeletes();
        });

        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->integer('company_id')->nullable();
            $table->integer('branch_id')->nullable();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('value')->nullable();
            $table->nullableTimestamps();
        });

        Schema::create('staff_restrictions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('staff_id');
            $table->string('restrict_day_of_week');
            $table->time('restrict_login_time');
            $table->boolean('restrict_backdating');
            $table->boolean('restrict_repayment_approval');
            $table->boolean('restrict_savings_transactions_approval');
            $table->nullableTimestamps();
        });

        Schema::create('staff_branches', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('staff_id');
            $table->enum('status', ['active','inactive'])->default('active');
            $table->nullableTimestamps();
        });

        Schema::create('staff_permissions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('staff_id');
            $table->string('permission');
            $table->nullableTimestamps();
        });

        Schema::create('role_permissions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('role_id');
            $table->unsignedBigInteger('permission_id');
            $table->nullableTimestamps();
        });

        Schema::create('rbac_roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name');
            $table->nullableTimestamps();
        });

        Schema::create('rbac_permissions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('guard_name');
            $table->nullableTimestamps();
        });

        Schema::create('rbac_model_has_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('role_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
        });

        Schema::create('rbac_model_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
        });

        Schema::create('rbac_role_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->unsignedBigInteger('role_id');
        });

        Schema::create('security_questions', function (Blueprint $table) {
            $table->id();
            $table->string('question', 191);
            $table->boolean('is_active')->default(1);
            $table->nullableTimestamps();
        });

        Schema::create('api_keys', function (Blueprint $table) {
            $table->id();
            $table->integer('company_id')->nullable();
            $table->integer('branch_id')->nullable();
            $table->string('public_key');
            $table->string('secret_key');
            $table->string('type')->default('test');
            $table->nullableTimestamps();
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('api_keys');
        Schema::dropIfExists('security_questions');
        Schema::dropIfExists('rbac_role_has_permissions');
        Schema::dropIfExists('rbac_model_has_permissions');
        Schema::dropIfExists('rbac_model_has_roles');
        Schema::dropIfExists('rbac_permissions');
        Schema::dropIfExists('rbac_roles');
        Schema::dropIfExists('role_permissions');
        Schema::dropIfExists('staff_permissions');
        Schema::dropIfExists('staff_branches');
        Schema::dropIfExists('staff_restrictions');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('staffs');
        Schema::dropIfExists('users');
    }
};