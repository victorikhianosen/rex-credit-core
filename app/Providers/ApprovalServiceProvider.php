<?php

namespace App\Providers;

use App\Services\Approvals\ActionRegistry;
use App\Services\Approvals\ApprovalGate;
use App\Services\Approvals\Contracts\ApprovalExecutor;
use Illuminate\Support\ServiceProvider;

/**
 * Wires the maker–checker framework. See docs/maker-checker-plan.md.
 *
 * Phase 0: config('approvals.executors') is empty, so nothing is enrolled and
 * the framework is inert until an action is registered here and its
 * approval_policies row is enabled.
 */
class ApprovalServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ActionRegistry::class, function () {
            $registry = new ActionRegistry;

            foreach ((array) config('approvals.executors', []) as $class) {
                $executor = $this->app->make($class);
                if ($executor instanceof ApprovalExecutor) {
                    $registry->register($executor);
                }
            }

            return $registry;
        });

        $this->app->singleton(ApprovalGate::class);
    }
}
