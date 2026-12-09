<?php

namespace Tests\Unit;

use App\Services\Migration\MifosMigrationPlanner;
use PHPUnit\Framework\TestCase;

class MifosMigrationPlannerTest extends TestCase
{
    private function row(?string $accountNo, ?string $bvn = null, ?string $email = null, string $status = 'ACTIVE'): array
    {
        return ['account_no' => $accountNo, 'status' => $status, 'bvn' => $bvn, 'email' => $email];
    }

    public function test_single_account_people_all_go_to_pass_one(): void
    {
        $plan = (new MifosMigrationPlanner())->plan([
            2 => $this->row('1100000001', '22200000001', 'a@x.com'),
            3 => $this->row('1100000002', '22200000002', 'b@x.com'),
        ]);

        $this->assertSame([1 => [2, 3]], $plan['passes']);
        $this->assertSame([], $plan['siblings']);
    }

    public function test_each_further_account_of_a_person_gets_its_own_pass(): void
    {
        $plan = (new MifosMigrationPlanner())->plan([
            2 => $this->row('1100198655', '22248391289'),
            3 => $this->row('1100198665', '22248391289'),
            4 => $this->row('1100000001', '22200000001'),
            5 => $this->row('1100199284', '22248391289'),
        ]);

        $this->assertSame([1 => [2, 4], 2 => [3], 3 => [5]], $plan['passes']);
        $this->assertSame(['1100198655', '1100198665'], $plan['siblings'][5]);
    }

    public function test_second_account_with_same_bvn_goes_to_pass_two_with_siblings(): void
    {
        $plan = (new MifosMigrationPlanner())->plan([
            2 => $this->row('8024994488', '22838230143', 'ahmad@x.com'),
            3 => $this->row('1100000009', '22200000009', 'other@x.com'),
            4 => $this->row('1100197170', '22838230143', 'AHMAD@x.com'),
        ]);

        $this->assertSame([2, 3], $plan['passes'][1]);
        $this->assertSame([4], $plan['passes'][2]);
        $this->assertSame(['1100197170'], $plan['siblings'][2]);
        $this->assertSame(['8024994488'], $plan['siblings'][4]);
    }

    public function test_shared_email_with_different_bvns_stays_two_people(): void
    {
        $plan = (new MifosMigrationPlanner())->plan([
            2 => $this->row('9048072966', '22774501590', 'shared@x.com'),
            3 => $this->row('1100195970', '22182587250', 'shared@x.com'),
        ]);

        $this->assertSame([2, 3], $plan['passes'][1]);
        $this->assertSame([], $plan['siblings']);
    }

    public function test_row_without_bvn_joins_the_bvn_person_sharing_its_email(): void
    {
        $plan = (new MifosMigrationPlanner())->plan([
            2 => $this->row('1100000001', '22200000001', 'p@x.com'),
            3 => $this->row('1100000002', null, 'P@x.com'),
        ]);

        $this->assertSame([3], $plan['passes'][2]);
        $this->assertSame(['1100000001'], $plan['siblings'][3]);
    }

    public function test_row_without_bvn_is_not_folded_when_the_email_is_ambiguous(): void
    {
        $plan = (new MifosMigrationPlanner())->plan([
            2 => $this->row('1100000001', '22200000001', 'p@x.com'),
            3 => $this->row('1100000002', '22200000002', 'p@x.com'),
            4 => $this->row('1100000003', null, 'p@x.com'),
        ]);

        $this->assertSame([2, 3, 4], $plan['passes'][1]);
        $this->assertSame([], $plan['siblings']);
    }

    public function test_email_only_people_are_grouped(): void
    {
        $plan = (new MifosMigrationPlanner())->plan([
            2 => $this->row('1100000001', null, 'q@x.com'),
            3 => $this->row('1100000002', 'not-a-bvn', 'q@x.com'),
        ]);

        $this->assertSame([2], $plan['passes'][1]);
        $this->assertSame([3], $plan['passes'][2]);
    }

    public function test_inactive_and_duplicate_rows_never_form_groups(): void
    {
        $plan = (new MifosMigrationPlanner())->plan([
            2 => $this->row('1100000001', '22200000001'),
            3 => $this->row('1100000002', '22200000001', null, 'DEACTIVATED'),
            4 => $this->row('1100000001', '22200000001'),
        ]);

        $this->assertSame([2, 3, 4], $plan['passes'][1]);
        $this->assertSame([4 => 2], $plan['duplicates']);
        $this->assertSame([], $plan['siblings']);
    }

    public function test_chunks_count_only_active_rows(): void
    {
        $rows = [
            2 => $this->row('1', null, null, 'ACTIVE'),
            3 => $this->row('2', null, null, 'DEACTIVATED'),
            4 => $this->row('3', null, null, 'ACTIVE'),
            5 => $this->row('4', null, null, 'ACTIVE'),
        ];

        $chunks = (new MifosMigrationPlanner())->chunk($rows, [2, 3, 4, 5], 2);

        $this->assertSame([[2, 3, 4], [5]], $chunks);
    }
}
