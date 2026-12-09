<?php

namespace App\Http\Controllers;

use App\Models\LoanFormSchema;
use Database\Seeders\LoanFormSchemaSeeder;
use Illuminate\View\View;

/**
 * One-click, self-heal run of LoanFormSchemaSeeder, for environments (like staging) where
 * whoever hit the "This loan is not open for applications yet" error has no shell/DB access
 * to run `php artisan db:seed --class=LoanFormSchemaSeeder` themselves. Deliberately
 * unauthenticated, same as /fix-gl-mapping. Safe to run again: the seeder uses
 * updateOrCreate, so re-running just re-applies the same active schemas.
 */
class FixLoanFormController extends Controller
{
    private const TYPES = ['working_capital', 'invoice_discounting', 'contract_financing'];

    public function run(LoanFormSchemaSeeder $seeder): View
    {
        $before = $this->statuses();

        $seeder->run();

        $after = $this->statuses();

        $results = collect(self::TYPES)->map(fn (string $type) => [
            'loan_type' => $type,
            'before' => $before[$type] ?? 'missing',
            'after' => $after[$type] ?? 'missing',
            'action' => ($before[$type] ?? null) === 'active' ? 'already active' : 'seeded',
        ])->values();

        return view('fix-loan-form', ['results' => $results]);
    }

    /** @return array<string,string> loan_type => status */
    private function statuses(): array
    {
        return LoanFormSchema::whereIn('loan_type', self::TYPES)->pluck('status', 'loan_type')->all();
    }
}
