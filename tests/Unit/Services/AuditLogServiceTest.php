<?php

namespace Tests\Unit\Services;

use App\Services\AuditLogService;
use Illuminate\Http\Request;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use PHPUnit\Framework\TestCase;

/**
 * Every state-changing request is audited, including legacy GET action links.
 */
class AuditLogServiceTest extends TestCase
{
    /** @dataProvider auditableRequests */
    public function test_actions_are_auditable(string $method, string $uri): void
    {
        $this->assertTrue((new AuditLogService)->isAuditableAction(Request::create($uri, $method)));
    }

    public static function auditableRequests(): array
    {
        return [
            'post on any path'      => ['POST', '/admin/rewards/store'],
            'put'                   => ['PUT', '/admin/expenses/5'],
            'patch'                 => ['PATCH', '/admin/branches/2'],
            'delete'                => ['DELETE', '/admin/expenses/5'],
            'get delete link'       => ['GET', '/loans/delete_loan/12'],
            'get journal delete'    => ['GET', '/accounting/delete_journal_entry/9'],
            'get repayment approve' => ['GET', '/repayments/approve_repayments_branch/3'],
        ];
    }

    public function test_plain_page_views_are_not_audited(): void
    {
        $this->assertFalse((new AuditLogService)->isAuditableAction(Request::create('/loans/view_loan/12', 'GET')));
    }

    public function test_flashed_error_marks_a_redirect_as_failed(): void
    {
        $request = $this->requestWithSession();
        $request->session()->flash('error', 'Cannot delete the borrower');

        $this->assertSame(
            ['outcome' => 'failed', 'feedback' => 'Cannot delete the borrower'],
            (new AuditLogService)->describeOutcome($request, 302)
        );
    }

    public function test_flashed_success_marks_a_redirect_as_succeeded(): void
    {
        $request = $this->requestWithSession();
        $request->session()->flash('success', 'Borrower deleted successfully!');

        $this->assertSame(
            ['outcome' => 'success', 'feedback' => 'Borrower deleted successfully!'],
            (new AuditLogService)->describeOutcome($request, 302)
        );
    }

    public function test_message_flashed_by_the_previous_request_is_ignored(): void
    {
        $request = $this->requestWithSession();
        $request->session()->flash('error', 'Stale error');
        $request->session()->ageFlashData();

        $this->assertSame(
            ['outcome' => 'success', 'feedback' => null],
            (new AuditLogService)->describeOutcome($request, 302)
        );
    }

    public function test_error_status_is_a_failure(): void
    {
        $this->assertSame('failed', (new AuditLogService)->describeOutcome($this->requestWithSession(), 500)['outcome']);
    }

    public function test_input_keeps_ids_and_redacts_secrets(): void
    {
        $request = Request::create('/borrowers/delete_borrower', 'GET', [
            'borrower_id'     => '16685',
            'opening_balance' => '500',
            'password'        => 'hunter2',
            'transaction_pin' => '1234',
            'bvn'             => '22222222222',
            '_token'          => 'csrf',
        ]);

        $this->assertSame([
            'borrower_id'     => '16685',
            'opening_balance' => '500',
            'password'        => '[redacted]',
            'transaction_pin' => '[redacted]',
            'bvn'             => '[redacted]',
        ], (new AuditLogService)->sanitizedInput($request));
    }

    private function requestWithSession(): Request
    {
        $request = Request::create('/borrowers/delete_borrower', 'GET');
        $request->setLaravelSession(new Store('test', new ArraySessionHandler(10)));

        return $request;
    }
}
