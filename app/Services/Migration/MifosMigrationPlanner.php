<?php

namespace App\Services\Migration;

/**
 * Pure planning step for a Mifos borrower+savings migration file — no DB, no
 * HTTP — so the controller can split the file before any job runs.
 *
 * One person can own several accounts in the export. Every account becomes
 * its own Savings row, but all of them must hang off the SAME Borrower. Rows
 * are grouped into "persons":
 *
 *  - by BVN when the row carries a valid 11-digit BVN — two rows that share
 *    an email but carry different BVNs are different people (seen in the
 *    real export), so email alone is never trusted over BVN;
 *  - otherwise by email, folded into a BVN person when exactly one BVN in the
 *    file uses that email.
 *
 * The first ACTIVE row of each person goes to pass 1 (creates the Borrower),
 * the second to pass 2, the third to pass 3, and so on. Each pass only runs
 * after the previous one has finished, so no two rows of one person are ever
 * in flight at the same time and parallel chunks can never race to create
 * the same person twice.
 * Each grouped row also carries its siblings' account numbers, which is how
 * ProcessMifosMigrationJob finds the Borrower to attach to — including on a
 * re-run, where the sibling may have been created by an earlier upload.
 */
class MifosMigrationPlanner
{
    /**
     * @param  array<int, array{account_no: ?string, status: ?string, bvn: ?string, email: ?string}>  $rows  CSV line number => row
     * @return array{
     *     duplicates: array<int, int>,
     *     siblings: array<int, string[]>,
     *     passes: array<int, int[]>,
     * }
     */
    public function plan(array $rows): array
    {
        ksort($rows);

        $duplicates = [];
        $firstSeen = [];
        foreach ($rows as $rowNum => $row) {
            $accountNo = $this->clean($row['account_no'] ?? null);
            if ($accountNo === null) {
                continue;
            }
            if (isset($firstSeen[$accountNo])) {
                $duplicates[$rowNum] = $firstSeen[$accountNo];
            } else {
                $firstSeen[$accountNo] = $rowNum;
            }
        }

        // Only ACTIVE, non-duplicate rows with an account number can create anything.
        $live = array_filter($rows, fn ($row, $rowNum) => !isset($duplicates[$rowNum])
            && $this->clean($row['account_no'] ?? null) !== null
            && strtoupper((string) $this->clean($row['status'] ?? null)) === 'ACTIVE', ARRAY_FILTER_USE_BOTH);

        $emailBvns = [];
        foreach ($live as $row) {
            $bvn = $this->bvn($row['bvn'] ?? null);
            $email = $this->email($row['email'] ?? null);
            if ($bvn !== null && $email !== null) {
                $emailBvns[$email][$bvn] = true;
            }
        }

        $members = [];
        $personOf = [];
        foreach ($live as $rowNum => $row) {
            $key = $this->personKey($row, $emailBvns);
            if ($key === null) {
                continue;
            }
            $personOf[$rowNum] = $key;
            $members[$key][] = $rowNum;
        }

        $siblings = [];
        $passes = [1 => []];
        foreach ($rows as $rowNum => $row) {
            $key = $personOf[$rowNum] ?? null;
            if ($key === null || count($members[$key]) === 1) {
                $passes[1][] = $rowNum;
                continue;
            }

            $siblings[$rowNum] = array_values(array_map(
                fn ($other) => $this->clean($rows[$other]['account_no']),
                array_filter($members[$key], fn ($other) => $other !== $rowNum)
            ));
            $passes[array_search($rowNum, $members[$key], true) + 1][] = $rowNum;
        }
        ksort($passes);

        return ['duplicates' => $duplicates, 'siblings' => $siblings, 'passes' => $passes];
    }

    /**
     * Splits one pass's row numbers into chunks holding at most $wave ACTIVE
     * rows each (non-ACTIVE rows never reach the balance enquiry, so they ride
     * along without counting).
     *
     * @param  int[]  $rowNums
     * @return array<int, int[]>
     */
    public function chunk(array $rows, array $rowNums, int $wave): array
    {
        $wave = max(1, $wave);
        $chunks = [];
        $current = [];
        $active = 0;

        foreach ($rowNums as $rowNum) {
            $current[] = $rowNum;
            if (strtoupper((string) $this->clean($rows[$rowNum]['status'] ?? null)) === 'ACTIVE' && ++$active >= $wave) {
                $chunks[] = $current;
                $current = [];
                $active = 0;
            }
        }
        if ($current) {
            $chunks[] = $current;
        }

        return $chunks;
    }

    private function personKey(array $row, array $emailBvns): ?string
    {
        $bvn = $this->bvn($row['bvn'] ?? null);
        if ($bvn !== null) {
            return 'bvn:' . $bvn;
        }

        $email = $this->email($row['email'] ?? null);
        if ($email === null) {
            return null;
        }

        $bvns = array_keys($emailBvns[$email] ?? []);

        return count($bvns) === 1 ? 'bvn:' . $bvns[0] : 'email:' . $email;
    }

    private function bvn(?string $value): ?string
    {
        $value = $this->clean($value);

        return ($value !== null && preg_match('/^\d{11}$/', $value)) ? $value : null;
    }

    private function email(?string $value): ?string
    {
        $value = $this->clean($value);

        return $value !== null ? strtolower($value) : null;
    }

    private function clean(?string $value): ?string
    {
        $value = $value === null ? null : trim($value);

        return $value === '' ? null : $value;
    }
}
