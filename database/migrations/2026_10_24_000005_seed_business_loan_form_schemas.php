<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The working capital, invoice discounting and contract financing (LPO) forms the customer portal renders.
 * Data only, and safe to run again: a form that already exists is left exactly as it is.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('loan_form_schemas')) {
            return;
        }

        foreach (require database_path('data/business_loan_form_schemas.php') as $form) {
            $exists = DB::table('loan_form_schemas')->where('loan_type', $form['loan_type'])->exists();
            if ($exists) {
                continue;
            }

            DB::table('loan_form_schemas')->insert([
                'loan_type' => $form['loan_type'],
                'name' => $form['name'],
                'category' => $form['category'],
                'type' => $form['type'],
                'status' => $form['status'],
                'schema' => json_encode($form['schema']),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Forms may have been edited by staff since; never remove them from here.
    }
};
