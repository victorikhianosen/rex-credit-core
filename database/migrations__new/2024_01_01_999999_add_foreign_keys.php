<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->foreign('user_id')->references('id')->on('users');
        });

        Schema::table('billings', function (Blueprint $table) {
            $table->foreign('plan_id')->references('id')->on('plans');
        });

        Schema::table('borrower_files', function (Blueprint $table) {
            $table->foreign('borrower_id')->references('id')->on('borrowers');
        });

        Schema::table('borrower_security_questions', function (Blueprint $table) {
            $table->foreign('borrower_id')->references('id')->on('borrowers')->onDelete('cascade');
        });

        Schema::table('collectors', function (Blueprint $table) {
            $table->foreign('branch_id')->references('id')->on('branches');
        });

        Schema::table('custom_fields_value', function (Blueprint $table) {
            $table->foreign('custom_fields_id')->references('id')->on('custom_fields');
        });

        Schema::table('loan_penalty', function (Blueprint $table) {
            $table->foreign('loan_product_id')->references('id')->on('loan_products');
        });

        Schema::table('rbac_model_has_permissions', function (Blueprint $table) {
            $table->foreign('permission_id')->references('id')->on('rbac_permissions')->onDelete('cascade');
        });

        Schema::table('rbac_model_has_roles', function (Blueprint $table) {
            $table->foreign('role_id')->references('id')->on('rbac_roles')->onDelete('cascade');
        });

        Schema::table('rbac_role_has_permissions', function (Blueprint $table) {
            $table->foreign('permission_id')->references('id')->on('rbac_permissions')->onDelete('cascade');
        });

        Schema::table('referral_commissions', function (Blueprint $table) {
            $table->foreign('referred_id')->references('id')->on('borrowers')->onDelete('cascade');
        });

        Schema::table('role_permissions', function (Blueprint $table) {
            $table->foreign('permission_id')->references('id')->on('permissions')->onDelete('cascade');
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('activity_logs', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
        });
        Schema::table('billings', function (Blueprint $table) {
            $table->dropForeign(['plan_id']);
        });
        Schema::table('borrower_files', function (Blueprint $table) {
            $table->dropForeign(['borrower_id']);
        });
        Schema::table('borrower_security_questions', function (Blueprint $table) {
            $table->dropForeign(['borrower_id']);
        });
        Schema::table('collectors', function (Blueprint $table) {
            $table->dropForeign(['branch_id']);
        });
        Schema::table('custom_fields_value', function (Blueprint $table) {
            $table->dropForeign(['custom_fields_id']);
        });
        Schema::table('loan_penalty', function (Blueprint $table) {
            $table->dropForeign(['loan_product_id']);
        });
        Schema::table('rbac_model_has_permissions', function (Blueprint $table) {
            $table->dropForeign(['permission_id']);
        });
        Schema::table('rbac_model_has_roles', function (Blueprint $table) {
            $table->dropForeign(['role_id']);
        });
        Schema::table('rbac_role_has_permissions', function (Blueprint $table) {
            $table->dropForeign(['permission_id']);
        });
        Schema::table('referral_commissions', function (Blueprint $table) {
            $table->dropForeign(['referred_id']);
        });
        Schema::table('role_permissions', function (Blueprint $table) {
            $table->dropForeign(['permission_id']);
        });
    }
};
