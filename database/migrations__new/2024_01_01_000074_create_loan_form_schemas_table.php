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
        if (!Schema::hasTable('loan_form_schemas')) {
            Schema::create('loan_form_schemas', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('company_id')->nullable();
                $table->unsignedBigInteger('branch_id')->nullable();
                $table->string('name')->nullable();
                $table->string('category')->nullable();
                $table->string('type')->nullable();
                $table->string('status')->nullable();
                $table->string('loan_type');
                $table->longText('schema');
                $table->string('product_name')->nullable();
                $table->decimal('interest_rate', 8, 2)->nullable();
                $table->string('interest_posting_frequency')->nullable();
                $table->longText('branch_ids')->nullable();
                $table->string('first_name')->nullable();
                $table->string('last_name')->nullable();
                $table->unsignedBigInteger('attached_staff_id')->nullable();
                $table->integer('restricted_access')->default(0);
                $table->timestamps();
            });
            return;
        }

        Schema::table('loan_form_schemas', function (Blueprint $table) {
            if (!Schema::hasColumn('loan_form_schemas', 'company_id')) {
                $table->unsignedBigInteger('company_id')->nullable();
            }
            if (!Schema::hasColumn('loan_form_schemas', 'branch_id')) {
                $table->unsignedBigInteger('branch_id')->nullable();
            }
            if (!Schema::hasColumn('loan_form_schemas', 'name')) {
                $table->string('name')->nullable();
            }
            if (!Schema::hasColumn('loan_form_schemas', 'category')) {
                $table->string('category')->nullable();
            }
            if (!Schema::hasColumn('loan_form_schemas', 'type')) {
                $table->string('type')->nullable();
            }
            if (!Schema::hasColumn('loan_form_schemas', 'status')) {
                $table->string('status')->nullable();
            }
            if (!Schema::hasColumn('loan_form_schemas', 'loan_type')) {
                $table->string('loan_type')->nullable();
            }
            if (!Schema::hasColumn('loan_form_schemas', 'schema')) {
                $table->longText('schema')->nullable();
            }
            if (!Schema::hasColumn('loan_form_schemas', 'product_name')) {
                $table->string('product_name')->nullable();
            }
            if (!Schema::hasColumn('loan_form_schemas', 'interest_rate')) {
                $table->decimal('interest_rate', 8, 2)->nullable();
            }
            if (!Schema::hasColumn('loan_form_schemas', 'interest_posting_frequency')) {
                $table->string('interest_posting_frequency')->nullable();
            }
            if (!Schema::hasColumn('loan_form_schemas', 'branch_ids')) {
                $table->longText('branch_ids')->nullable();
            }
            if (!Schema::hasColumn('loan_form_schemas', 'first_name')) {
                $table->string('first_name')->nullable();
            }
            if (!Schema::hasColumn('loan_form_schemas', 'last_name')) {
                $table->string('last_name')->nullable();
            }
            if (!Schema::hasColumn('loan_form_schemas', 'attached_staff_id')) {
                $table->unsignedBigInteger('attached_staff_id')->nullable();
            }
            if (!Schema::hasColumn('loan_form_schemas', 'restricted_access')) {
                $table->integer('restricted_access')->default(0);
            }
            if (!Schema::hasColumn('loan_form_schemas', 'created_at') && !Schema::hasColumn('loan_form_schemas', 'updated_at')) {
                $table->timestamps();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('loan_form_schemas');
    }
};
