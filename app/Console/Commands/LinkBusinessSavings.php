<?php

namespace App\Console\Commands;

use App\Models\BusinessApplication;
use App\Models\Savings;
use App\Services\AuditLogService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Backfill: bind each business's existing savings account as its provisioning /
 * parent account (savings.business_id + account_type = 'business') so
 * sub-accounts can be created and mirrored to it. Imported / migrated business
 * accounts arrive linked to the borrower only.
 *
 * See docs/business-savings-account-linking-plan.md §3.4.
 *
 *   php artisan businesses:link-savings                 # dry run (report only)
 *   php artisan businesses:link-savings --apply         # write
 *   php artisan businesses:link-savings --company=9 --apply
 *
 * Auto-links only when there is exactly ONE eligible candidate, or exactly one
 * candidate on a business savings product. Anything else is reported as
 * unresolved for an operator to fix via the "Set as business account" UI.
 */
class LinkBusinessSavings extends Command
{
    protected $signature = 'businesses:link-savings {--company= : Limit to one company id} {--apply : Actually write (default: dry run)}';

    protected $description = "Link each business's existing savings account as its parent (business_id + account_type='business')";

    private const BLOCKED_TYPES = ['placement', 'corporate', 'master', 'pool'];

    public function handle(AuditLogService $audit): int
    {
        $apply = (bool) $this->option('apply');
        $companyOpt = $this->option('company');

        $mode = $apply ? 'APPLY' : 'DRY RUN';
        $this->info("businesses:link-savings — {$mode}");

        $businesses = BusinessApplication::withoutGlobalScopes()
            ->when($companyOpt, fn ($q) => $q->where('company_id', (int) $companyOpt))
            ->orderBy('id')
            ->get();

        $linked = 0;
        $alreadyLinked = 0;
        $unresolved = [];

        foreach ($businesses as $b) {
            if (! $b->borrower_id) {
                $unresolved[] = [$b->id, '(no borrower)', ''];
                continue;
            }

            $hasParent = Savings::withoutGlobalScopes()
                ->where('business_id', $b->id)
                ->where('account_type', 'business')
                ->exists();

            if ($hasParent) {
                $alreadyLinked++;
                continue;
            }

            $candidates = Savings::withoutGlobalScopes()
                ->with('savings_product')
                ->where('borrower_id', $b->borrower_id)
                ->where('company_id', $b->company_id)
                ->where(function ($q) use ($b) {
                    $q->whereNull('business_id')->orWhere('business_id', $b->id);
                })
                ->get()
                ->reject(fn ($s) => $s->account_type && in_array(strtolower($s->account_type), self::BLOCKED_TYPES, true))
                ->values();

            $target = null;

            if ($candidates->count() === 1) {
                $target = $candidates->first();
            } elseif ($candidates->count() > 1) {
                $bizProduct = $candidates->filter(
                    fn ($s) => optional($s->savings_product)->account_type === 'business'
                )->values();

                if ($bizProduct->count() === 1) {
                    $target = $bizProduct->first();
                }
            }

            if (! $target) {
                $unresolved[] = [
                    $b->id,
                    $b->business_name ?: ('borrower #' . $b->borrower_id),
                    $candidates->pluck('account_number')->implode(', ') ?: '(none)',
                ];
                continue;
            }

            $this->line(sprintf(
                '  business #%d  ->  %s  (%s)%s',
                $b->id,
                $target->account_number,
                optional($target->savings_product)->product_name ?: $target->account_type ?: 'n/a',
                $apply ? '' : '   [would link]'
            ));

            if ($apply) {
                DB::transaction(function () use ($b, $target, $audit) {
                    $prev = ['account_type' => $target->account_type, 'business_id' => $target->business_id];
                    $target->update(['business_id' => $b->id, 'account_type' => 'business']);

                    $audit->log([
                        'user_type'    => 'system',
                        'action'       => 'business_savings_linked',
                        'category'     => 'savings',
                        'severity'     => 'high',
                        'company_id'   => $b->company_id,
                        'message'      => "Backfill: linked savings {$target->account_number} as business account for business #{$b->id}",
                        'subject_type' => Savings::class,
                        'subject_id'   => $target->id,
                        'meta'         => ['business_id' => $b->id, 'previous' => $prev, 'origin' => 'console'],
                    ]);
                });
            }

            $linked++;
        }

        $this->newLine();
        $this->info(sprintf(
            '%s: %d business(es), already linked %d, %s %d, unresolved %d',
            $mode,
            $businesses->count(),
            $alreadyLinked,
            $apply ? 'linked' : 'would link',
            $linked,
            count($unresolved)
        ));

        if ($unresolved) {
            $this->newLine();
            $this->warn('Unresolved — link manually via "Set as business account":');
            $this->table(['Business #', 'Name', 'Candidate account_no(s)'], $unresolved);
        }

        if (! $apply && $linked > 0) {
            $this->newLine();
            $this->comment('Re-run with --apply to write these changes.');
        }

        return self::SUCCESS;
    }
}
