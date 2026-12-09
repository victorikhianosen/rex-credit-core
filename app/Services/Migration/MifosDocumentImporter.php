<?php

namespace App\Services\Migration;

use App\Models\KycDocument;
use App\Services\FileUploadService;
use Illuminate\Support\Facades\DB;

/**
 * Copies legacy RexBank documents (ba_documents rows and
 * ba_user_profiles.photo_link) onto borrowers and business applications that
 * the earlier Mifos migration steps already created. Shared by
 * ProcessMifosDocumentMigrationJob (CSV export, files fetched from legacy
 * storage) and the mifos:migrate-document-blobs command (files held in the
 * legacy row itself) — callers only differ in how a row's bytes are read.
 *
 * Row shape (09_documents export): legacy_ref, account_no, owner_account_nos
 * ("|"-separated), business_count, document_type, document_title,
 * document_name, source_kind, source_ref, verified_status, verified_date,
 * created_date.
 *
 * Matching, in order:
 *  - the borrower is the owner of the first migrated Savings row among the
 *    document's own account_no, then the legacy owner's other accounts; it
 *    must still be kyc_status 'is_migrated_user' (same rule as the KYC
 *    backfill), so borrowers who have since been through real KYC are never
 *    touched;
 *  - the business is whatever business_applications row the document's OWN
 *    account is the parent account of (savings.business_id). ba_documents
 *    carries no business code, so an account that owned two legacy businesses
 *    resolves to the one linked to it and the row is flagged.
 *
 * Additive only: a kyc_documents row that already exists for the same
 * (borrower, business, type) is never replaced, and borrowers / business
 * columns are only filled while blank. Legacy duplicates are collapsed to one
 * winner per target — verified over pending over rejected, then newest — and
 * a rejected document never fills a borrower or business column.
 */
class MifosDocumentImporter
{
    /**
     * Normalised legacy document_type => [kyc_documents type, scope, borrowers column, business_applications column].
     * scope: 'borrower' (business_id NULL), 'business' (needs a migrated business),
     * 'both' (the borrower, plus the business when the account has one).
     */
    private const TYPE_MAP = [
        'profile_photo' => [null, 'borrower', 'photo', null], // synthetic: ba_user_profiles.photo_link
        'passport_photo' => ['photo', 'borrower', 'passport_photo', null],
        'signature' => ['signature', 'borrower', 'sign', null],
        'nin_slip' => ['nin_slip', 'borrower', 'nin_slip_image', null],
        'nin' => ['nin_slip', 'borrower', 'nin_slip_image', null],
        'identification_document' => ['valid_id', 'borrower', null, null],
        'id_card' => ['valid_id', 'borrower', null, null],
        'international_passport' => ['valid_id', 'borrower', null, null],
        'driver_s_license' => ['valid_id', 'borrower', null, null],
        'voter_s_card' => ['valid_id', 'borrower', null, null],
        'utility_bill' => ['utility_bill', 'both', null, null],
        'cac_certificate_of_registration' => ['cac_certificate', 'business', null, null],
        'cac_certificate' => ['cac_certificate', 'business', null, null],
        'cac' => ['cac_certificate', 'business', null, null],
        'cac_cert' => ['cac_certificate', 'business', null, null],
        'business_reg_doc' => ['cac_certificate', 'business', null, null],
        'business_registration_doc' => ['cac_certificate', 'business', null, null],
        'cooperative_registration_document' => ['cac_certificate', 'business', null, null],
        'application_for_registration' => ['application_doc', 'business', null, null],
        'cac_application_for_registration' => ['application_doc', 'business', null, null],
        'business_document_i' => ['application_doc', 'business', null, null],
        'memorandum_and_article_of_association' => ['memart', 'business', null, null],
        'memorandum_of_association' => ['memart', 'business', null, null],
        'form_co7_particulars_of_directors' => ['form_c07', 'business', null, null],
        'co7' => ['form_c07', 'business', null, null],
        'form_co2_allotment_of_shares' => ['form_c02', 'business', null, null],
        'co2' => ['form_c02', 'business', null, null],
        'board_resolution' => ['board_resolution', 'business', null, null],
        'resolution_for_account_opening' => ['board_resolution', 'business', null, null],
        'copy_of_constitution' => ['constitution', 'business', null, null],
        'status_report' => ['status_report', 'business', null, null],
        'business_logo' => ['business_logo', 'business', null, 'logo'],
    ];

    /** Lowercased legacy verified_status => kyc_documents.status; anything else is 'pending'. */
    private const STATUS_MAP = [
        'approved' => 'verified',
        'approve' => 'verified',
        'y' => 'verified',
        'rejected' => 'rejected',
        'reject' => 'rejected',
    ];

    private const STATUS_RANK = ['verified' => 3, 'pending' => 2, 'rejected' => 1];

    private const EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'heic', 'bmp', 'tif', 'tiff', 'pdf'];

    private const MIME_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
        'image/heic' => 'heic',
        'image/bmp' => 'bmp',
        'image/tiff' => 'tif',
        'application/pdf' => 'pdf',
    ];

    public function __construct(private FileUploadService $uploads)
    {
    }

    /**
     * @param  array<int, array<string, ?string>>  $rows  row number => row
     * @param  callable(array): string  $fetch  reads a row's file bytes; throws on failure
     * @param  callable(array): bool  $probe  dry run only: whether a row's file is readable
     * @return array{imported: int, targets: int, already_present: int, skipped: string[], flagged: string[], errors: string[]}
     */
    public function run(array $rows, int $companyId, bool $dryRun, callable $fetch, callable $probe): array
    {
        $report = ['imported' => 0, 'targets' => 0, 'already_present' => 0, 'skipped' => [], 'flagged' => [], 'errors' => []];

        [$savingsByAccount, $borrowers, $businesses, $existingKyc] = $this->preload($rows, $companyId);

        // --- Plan: resolve every row to the targets it could fill ---
        $plans = [];
        $candidates = [];

        foreach ($rows as $rowNum => $row) {
            $label = $this->label($rowNum, $row);
            $rawType = $this->clean($row['document_type'] ?? null);
            $spec = self::TYPE_MAP[$this->typeKey($rawType)] ?? null;

            if ($spec === null) {
                $report['skipped'][] = "{$label}: unmapped document_type '" . ($rawType ?? '') . "'";
                continue;
            }
            if ($this->clean($row['source_kind'] ?? null) === null) {
                $report['skipped'][] = "{$label}: no file to copy";
                continue;
            }

            [$kycType, $scope, $borrowerColumn, $businessColumn] = $spec;

            $ownAccount = $this->clean($row['account_no'] ?? null);
            $accounts = array_values(array_unique(array_filter(array_merge(
                [$ownAccount],
                array_map(fn ($a) => $this->clean($a), explode('|', (string) ($row['owner_account_nos'] ?? '')))
            ))));

            $borrowerId = null;
            $sawAccount = false;
            foreach ($accounts as $accountNo) {
                $savings = $savingsByAccount[$accountNo] ?? null;
                if (!$savings) {
                    continue;
                }
                $sawAccount = true;
                if (isset($borrowers[$savings->borrower_id])) {
                    $borrowerId = (int) $savings->borrower_id;
                    break;
                }
            }

            if ($borrowerId === null) {
                $report['skipped'][] = $sawAccount
                    ? "{$label}: account owner is no longer a migrated record (kyc_status is not is_migrated_user)"
                    : "{$label}: no migrated account found (" . ($accounts ? implode(', ', $accounts) : 'no account number') . ')';
                continue;
            }

            $ownSavings = $ownAccount !== null ? ($savingsByAccount[$ownAccount] ?? null) : null;
            $businessId = ($ownSavings && (int) $ownSavings->borrower_id === $borrowerId && isset($businesses[$ownSavings->business_id]))
                ? (int) $ownSavings->business_id
                : null;

            if ($scope === 'business' && $businessId === null) {
                $report['skipped'][] = "{$label}: business document, but account " . ($ownAccount ?? '(none)') . ' is not the parent account of a migrated business';
                continue;
            }

            if ($businessId !== null && $scope !== 'borrower' && (int) ($row['business_count'] ?? 0) > 1) {
                $report['flagged'][] = "{$label}: account {$ownAccount} owned {$row['business_count']} legacy businesses; attached to business #{$businessId}, the one linked to the account";
            }

            $status = self::STATUS_MAP[strtolower((string) $this->clean($row['verified_status'] ?? null))] ?? 'pending';

            $targets = [];
            if ($kycType !== null) {
                if ($scope !== 'business') {
                    $targets["kyc:{$borrowerId}:-:{$kycType}"] = ['kyc', null, null];
                }
                if ($scope !== 'borrower' && $businessId !== null) {
                    $targets["kyc:{$borrowerId}:{$businessId}:{$kycType}"] = ['kyc', $businessId, null];
                }
            }
            if ($status !== 'rejected') {
                if ($borrowerColumn !== null) {
                    $targets["borrower:{$borrowerId}:{$borrowerColumn}"] = ['borrower_column', $borrowerId, $borrowerColumn];
                }
                if ($businessColumn !== null && $businessId !== null) {
                    $targets["business:{$businessId}:{$businessColumn}"] = ['business_column', $businessId, $businessColumn];
                }
            }

            $open = array_filter($targets, fn ($target, $key) => !$this->isFilled($key, $target, $borrowers, $businesses, $existingKyc), ARRAY_FILTER_USE_BOTH);
            if (!$open) {
                $report['already_present']++;
                continue;
            }

            $plans[$rowNum] = [
                'row' => $row,
                'label' => $label,
                'borrower_id' => $borrowerId,
                'kyc_type' => $kycType,
                'raw_type' => $rawType,
                'status' => $status,
                'targets' => [],
            ];
            foreach ($open as $key => $target) {
                $candidates[$key][$rowNum] = $target;
            }
        }

        // --- One winner per target: verified > pending > rejected, then newest, then last in file ---
        foreach ($candidates as $key => $rowTargets) {
            $rowNums = array_keys($rowTargets);
            usort($rowNums, fn ($a, $b) => [self::STATUS_RANK[$plans[$b]['status']], (string) ($plans[$b]['row']['created_date'] ?? ''), $b]
                <=> [self::STATUS_RANK[$plans[$a]['status']], (string) ($plans[$a]['row']['created_date'] ?? ''), $a]);
            $plans[$rowNums[0]]['targets'][$key] = $rowTargets[$rowNums[0]];
        }

        // --- Apply: one copied file per winning row, shared by all of its targets ---
        foreach ($plans as $plan) {
            if (!$plan['targets']) {
                $report['skipped'][] = "{$plan['label']}: superseded by a better or newer copy of the same document";
                continue;
            }

            if ($dryRun) {
                try {
                    $reachable = $probe($plan['row']);
                } catch (\Throwable $e) {
                    $report['errors'][] = "{$plan['label']}: " . $e->getMessage();
                    continue;
                }
                if ($reachable) {
                    $report['imported']++;
                    $report['targets'] += count($plan['targets']);
                } else {
                    $report['errors'][] = "{$plan['label']}: file not reachable at {$plan['row']['source_kind']} '{$plan['row']['source_ref']}'";
                }
                continue;
            }

            try {
                $content = $fetch($plan['row']);
            } catch (\Throwable $e) {
                $report['errors'][] = "{$plan['label']}: " . $e->getMessage();
                continue;
            }
            if ($content === '') {
                $report['errors'][] = "{$plan['label']}: file is empty";
                continue;
            }

            $path = "kyc/{$plan['borrower_id']}/mifos-" . $this->slug($plan['row']['legacy_ref'] ?? 'row') . '.' . $this->extension($plan['row'], $content);

            try {
                $stored = $this->uploads->put($path, $content);
            } catch (\Throwable $e) {
                $report['errors'][] = "{$plan['label']}: could not store copy: " . $e->getMessage();
                continue;
            }

            try {
                $written = DB::transaction(fn () => $this->write($plan, $stored));
            } catch (\Throwable $e) {
                $this->deleteQuietly($stored);
                $report['errors'][] = "{$plan['label']}: " . $e->getMessage();
                continue;
            }

            if ($written === 0) {
                // Filled by someone else since the plan was made.
                $this->deleteQuietly($stored);
                $report['already_present']++;
                continue;
            }

            $report['imported']++;
            $report['targets'] += $written;
        }

        return $report;
    }

    /** Writes every target of one row; returns how many were actually filled. */
    private function write(array $plan, string $stored): int
    {
        $row = $plan['row'];
        $written = 0;

        foreach ($plan['targets'] as [$kind, $id, $column]) {
            if ($kind === 'kyc') {
                $exists = KycDocument::where('borrower_id', $plan['borrower_id'])
                    ->where('document_type', $plan['kyc_type'])
                    ->when($id === null, fn ($q) => $q->whereNull('business_id'), fn ($q) => $q->where('business_id', $id))
                    ->exists();
                if ($exists) {
                    continue;
                }

                $title = $this->clean($row['document_title'] ?? null);
                KycDocument::create([
                    'borrower_id' => $plan['borrower_id'],
                    'business_id' => $id,
                    'document_type' => $plan['kyc_type'],
                    'file_path' => $stored,
                    'filename' => mb_substr($this->clean($row['document_name'] ?? null) ?? basename((string) ($row['source_ref'] ?? '')), 0, 191) ?: null,
                    'description' => 'mifos:' . ($row['legacy_ref'] ?? '') . " — legacy type '{$plan['raw_type']}'" . ($title !== null ? ", title '{$title}'" : ''),
                    'status' => $plan['status'],
                    'verified_at' => $plan['status'] === 'verified' ? $this->clean($row['verified_date'] ?? null) : null,
                ]);
                $written++;
                continue;
            }

            // Conditional update: only ever fills a blank, even if one was filled since the plan.
            $written += DB::table($kind === 'borrower_column' ? 'borrowers' : 'business_applications')
                ->where('id', $id)
                ->where(fn ($q) => $q->whereNull($column)->orWhere($column, ''))
                ->update([$column => $stored, 'updated_at' => now()]);
        }

        return $written;
    }

    /**
     * @return array{0: array<string, object>, 1: array<int, object>, 2: array<int, object>, 3: array<string, true>}
     */
    private function preload(array $rows, int $companyId): array
    {
        $accounts = [];
        foreach ($rows as $row) {
            foreach (array_merge([$row['account_no'] ?? null], explode('|', (string) ($row['owner_account_nos'] ?? ''))) as $accountNo) {
                if (($accountNo = $this->clean($accountNo)) !== null) {
                    $accounts[$accountNo] = true;
                }
            }
        }

        $savingsByAccount = [];
        foreach (array_chunk(array_keys($accounts), 1000) as $chunk) {
            DB::table('savings')
                ->where('company_id', $companyId)
                ->whereNull('deleted_at')
                ->whereIn('account_number', array_map('strval', $chunk))
                ->get(['account_number', 'borrower_id', 'business_id'])
                ->each(function ($s) use (&$savingsByAccount) {
                    $savingsByAccount[(string) $s->account_number] = $s;
                });
        }

        $borrowerIds = array_values(array_unique(array_map(fn ($s) => (int) $s->borrower_id, $savingsByAccount)));
        $businessIds = array_values(array_unique(array_filter(array_map(fn ($s) => (int) $s->business_id, $savingsByAccount))));

        $borrowers = [];
        foreach (array_chunk($borrowerIds, 1000) as $chunk) {
            DB::table('borrowers')
                ->where('company_id', $companyId)
                ->whereNull('deleted_at')
                ->where('kyc_status', 'is_migrated_user')
                ->whereIn('id', $chunk)
                ->get(['id', 'photo', 'passport_photo', 'sign', 'nin_slip_image'])
                ->each(function ($b) use (&$borrowers) {
                    $borrowers[(int) $b->id] = $b;
                });
        }

        $businesses = [];
        foreach (array_chunk($businessIds, 1000) as $chunk) {
            DB::table('business_applications')
                ->where('company_id', $companyId)
                ->whereNull('deleted_at')
                ->whereIn('id', $chunk)
                ->get(['id', 'logo'])
                ->each(function ($b) use (&$businesses) {
                    $businesses[(int) $b->id] = $b;
                });
        }

        $existingKyc = [];
        foreach (array_chunk(array_keys($borrowers), 1000) as $chunk) {
            DB::table('kyc_documents')
                ->whereIn('borrower_id', $chunk)
                ->get(['borrower_id', 'business_id', 'document_type'])
                ->each(function ($d) use (&$existingKyc) {
                    $existingKyc["kyc:{$d->borrower_id}:" . ($d->business_id ?: '-') . ":{$d->document_type}"] = true;
                });
        }

        return [$savingsByAccount, $borrowers, $businesses, $existingKyc];
    }

    private function isFilled(string $key, array $target, array $borrowers, array $businesses, array $existingKyc): bool
    {
        [$kind, $id, $column] = $target;

        return match ($kind) {
            'kyc' => isset($existingKyc[$key]),
            'borrower_column' => trim((string) ($borrowers[$id]->{$column} ?? '')) !== '',
            'business_column' => trim((string) ($businesses[$id]->{$column} ?? '')) !== '',
        };
    }

    private function extension(array $row, string $content): string
    {
        foreach ([(string) ($row['source_ref'] ?? ''), (string) ($row['document_name'] ?? '')] as $name) {
            $ext = strtolower(pathinfo((string) (parse_url($name, PHP_URL_PATH) ?: $name), PATHINFO_EXTENSION));
            if (in_array($ext, self::EXTENSIONS, true)) {
                return $ext === 'jpeg' ? 'jpg' : $ext;
            }
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($content) ?: '';

        return self::MIME_EXTENSIONS[$mime] ?? 'bin';
    }

    private function deleteQuietly(string $stored): void
    {
        try {
            $this->uploads->delete($stored);
        } catch (\Throwable) {
            // An orphaned copy is harmless; the row's error is already reported.
        }
    }

    /** "Driver's_License" / "CAC Certificate of registration" -> "driver_s_license" / "cac_certificate_of_registration". */
    private function typeKey(?string $type): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', '_', strtolower((string) $type)), '_');
    }

    private function slug(string $value): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($value)), '-') ?: 'row';
    }

    private function label(int $rowNum, array $row): string
    {
        $ref = $this->clean($row['legacy_ref'] ?? null);

        return "Row {$rowNum}" . ($ref !== null ? " ({$ref})" : '');
    }

    private function clean(?string $value): ?string
    {
        $value = $value === null ? null : trim($value);

        return $value === '' ? null : $value;
    }
}
