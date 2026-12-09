<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Lists loan applications attached to a customer whose email is not the applicant's: from before the quick forms
 * used the verified email as the only link. Read-only; staff decide what to do with each one.
 */
class AuditApplicationLinks extends Command
{
    protected $signature = 'loans:audit-application-links {--company= : company id (default REXCREDIT_COMPANY_ID)}';

    protected $description = 'Report applications linked to a borrower with a different (or no) email';

    public function handle(): int
    {
        $companyId = (int) ($this->option('company') ?: config('rexcredit.company_id'));

        $rows = DB::table('loan_applications as a')
            ->join('borrowers as b', 'b.id', '=', 'a.borrower_id')
            ->where('a.company_id', $companyId)
            ->whereNull('a.deleted_at')
            ->whereNotNull('a.email')
            ->where(fn ($q) => $q->whereNull('b.email')->orWhereRaw('LOWER(b.email) <> LOWER(a.email)'))
            ->orderBy('a.id')
            ->get(['a.id', 'a.reference', 'a.status', 'a.email as applicant_email', 'a.phone as applicant_phone', 'b.id as borrower_id', 'b.email as borrower_email', 'b.phone as borrower_phone']);

        if ($rows->isEmpty()) {
            $this->info('Every application is linked to a borrower with the same email.');

            return self::SUCCESS;
        }

        $this->table(
            ['Application', 'Reference', 'Status', 'Applicant email', 'Applicant phone', 'Borrower', 'Borrower email', 'Borrower phone'],
            $rows->map(fn ($r) => [$r->id, $r->reference, $r->status, $r->applicant_email, $r->applicant_phone, '#' . $r->borrower_id, $r->borrower_email ?: '(none)', $r->borrower_phone])->all(),
        );
        $this->warn($rows->count() . ' application(s) to review. Nothing was changed.');

        return self::SUCCESS;
    }
}
