<?php

namespace Tests\Feature;

use App\Http\Middleware\RequireDeletePermission;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Tests\TestCase;

/**
 * Every delete action needs records_delete (Super Admin only unless a role is
 * explicitly given it). The guard is a web-wide middleware, so it must catch
 * delete routes, controller methods named delete/destroy, and the
 * ?something_action=delete flags handled inside list pages.
 */
class RequireDeletePermissionTest extends TestCase
{
    private function request(string $uri, array $query = [], string $method = 'GET', ?bool $hasPermission = null, ?string $action = null): Request
    {
        $request = Request::create($uri, $method, $query);
        $request->headers->set('Accept', 'application/json');

        $route = new Route([$method], ltrim($uri, '/'), ['uses' => fn () => null, 'controller' => $action ?? 'App\Http\Controllers\X@index']);
        $request->setRouteResolver(fn () => $route);

        if ($hasPermission !== null) {
            $request->setUserResolver(fn () => (object) ['staff' => new class($hasPermission) {
                public function __construct(private bool $allowed) {}

                public function hasPermission(string $permission): bool
                {
                    return $this->allowed && $permission === 'records_delete';
                }
            }]);
        }

        return $request;
    }

    /** @dataProvider deleteRequests */
    public function test_delete_requests_are_detected(string $uri, array $query, ?string $action): void
    {
        $this->assertTrue(RequireDeletePermission::isDeleteRequest($this->request($uri, $query, 'GET', null, $action)));
    }

    public static function deleteRequests(): array
    {
        return [
            'delete uri' => ['/loans/delete_loan/5', [], null],
            'destroy method' => ['/terminals/5', [], 'App\Http\Controllers\TerminalController@destroy'],
            'action flag' => ['/admin/view_loan_fees', ['loan_fee_action' => 'delete', 'loan_fee_id' => 3], null],
            'delete_ param' => ['/loans/view_loan_details', ['delete_repayment' => 'delete'], null],
            'rollback' => ['/admin/rollback-business/bulk-delete', [], null],
        ];
    }

    /** @dataProvider safeRequests */
    public function test_non_delete_requests_are_not_flagged(string $uri, array $query): void
    {
        $this->assertFalse(RequireDeletePermission::isDeleteRequest($this->request($uri, $query)));
    }

    public static function safeRequests(): array
    {
        return [
            'plain page' => ['/loans/view_loans_branch', []],
            'deleted-record viewer' => ['/admin/audit_management/get_deleted_record', []],
            'column preference reset' => ['/collection_sheets/manage_daily_collection_sheet', ['delete_show_columns' => 1]],
            'other action' => ['/admin/view_loan_fees', ['loan_fee_action' => 'edit']],
        ];
    }

    public function test_staff_without_permission_is_blocked_and_with_permission_passes(): void
    {
        $middleware = new RequireDeletePermission();
        $next = fn () => response('ok');

        $denied = $middleware->handle($this->request('/loans/delete_loan/5', [], 'GET', false), $next);
        $this->assertSame(403, $denied->getStatusCode());

        $allowed = $middleware->handle($this->request('/loans/delete_loan/5', [], 'GET', true), $next);
        $this->assertSame('ok', $allowed->getContent());
    }

    public function test_non_delete_requests_pass_for_everyone(): void
    {
        $response = (new RequireDeletePermission())->handle(
            $this->request('/loans/view_loans_branch', [], 'GET', false),
            fn () => response('ok')
        );

        $this->assertSame('ok', $response->getContent());
    }
}
