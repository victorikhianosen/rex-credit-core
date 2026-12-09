<?php

namespace App\Console\Commands;

use App\Models\Borrower;
use App\Models\BusinessApplication;
use Illuminate\Console\Command;

class BackfillBusinessBorrowers extends Command
{
    protected $signature = 'borrowers:backfill-business
                            {--dry-run : Show what would change without writing}
                            {--chunk=100 : Number of records to process per batch}
                            {--limit= : Max number of records to process}';

    protected $description = 'Create borrowers for business_applications missing borrower_id and backfill the relation.';

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $chunk = (int) $this->option('chunk') ?: 100;
        $limit = $this->option('limit') ? (int) $this->option('limit') : null;

        $processed = 0;
        $created = 0;
        $linked = 0;
        $skipped = 0;

        $baseQuery = BusinessApplication::withoutGlobalScopes()
            ->whereNull('borrower_id')
            ->orderBy('id');

        $baseQuery->chunkById($chunk, function ($businesses) use (
            $dryRun,
            $limit,
            &$processed,
            &$created,
            &$linked,
            &$skipped
        ) {
            foreach ($businesses as $business) {
                $processed++;
                if ($limit !== null && $processed > $limit) {
                    return false;
                }

                $borrower = $this->findExistingBorrower($business);

                if (!$borrower) {
                    $borrower = $this->buildBorrowerFromBusiness($business);

                    if (!$borrower) {
                        $skipped++;
                        $this->warn("Skipped business_application {$business->id}: missing required data.");
                        continue;
                    }

                    if ($dryRun) {
                        $created++;
                        $this->line("Would create borrower for business_application {$business->id}.");
                    } else {
                        $borrower->save();
                        $created++;
                    }
                }

                if ($dryRun) {
                    $linked++;
                    $this->line("Would link business_application {$business->id} to borrower {$borrower->id}.");
                } else {
                    $business->borrower_id = $borrower->id;
                    $business->save();
                    $linked++;
                }
            }
        });

        $this->info("Processed: {$processed}, Created: {$created}, Linked: {$linked}, Skipped: {$skipped}");

        return Command::SUCCESS;
    }

    private function findExistingBorrower(BusinessApplication $business): ?Borrower
    {
        $query = Borrower::withoutGlobalScopes();

        if (!empty($business->company_id)) {
            $query->where('company_id', $business->company_id);
        }

        $query->where(function ($q) use ($business) {
            if (!empty($business->email)) {
                $q->orWhere('email', $business->email);
            }
            if (!empty($business->phone)) {
                $q->orWhere('phone', $business->phone);
            }
            if (!empty($business->bvn)) {
                $q->orWhere('bvn', $business->bvn);
            }
            if (!empty($business->bvn)) {
                $q->orWhere('unique_number', $business->bvn);
            }
        });

        return $query->first();
    }

    private function buildBorrowerFromBusiness(BusinessApplication $business): ?Borrower
    {
        if (empty($business->first_name) || empty($business->last_name)) {
            return null;
        }

        $borrower = new Borrower();
        $borrower->first_name = $business->first_name;
        $borrower->last_name = $business->last_name;
        $borrower->phone = $business->phone;
        $borrower->email = $business->email;
        $borrower->gender = $business->gender;
        $borrower->dob = $business->dob;
        $borrower->address = $business->residential_address;
        $borrower->state = $business->state;
        $borrower->city = $business->lga;
        $borrower->bvn = $business->bvn;
        $borrower->nin = $business->nin;
        $borrower->business_name = $business->business_name;
        $borrower->id_type = $business->bvn ? 'BVN' : ($business->nin ? 'NIN' : null);
        $borrower->id_value = $business->bvn ?: $business->nin;
        $borrower->passport_photo = $business->passport_photo ?? $business->photo;
        $borrower->nin_slip_image = $business->nin_slip_image;
        $borrower->sign = $business->sign;
        $borrower->customer_type = 'Business';
        $borrower->status = 'pending';
        $borrower->unique_number = $this->resolveUniqueNumber($business);
        $borrower->company_id = $business->company_id;
        $borrower->branch_id = $business->branch_id;

        return $borrower;
    }

    private function resolveUniqueNumber(BusinessApplication $business): string
    {
        $base = $business->bvn ?: $business->nin ?: ('BUS-' . $business->id);
        $unique = $base;
        $suffix = 1;

        while (Borrower::withoutGlobalScopes()->where('unique_number', $unique)->exists()) {
            $unique = $base . '-' . $suffix;
            $suffix++;
        }

        return $unique;
    }
}
