<?php

namespace App\Console\Commands;

use App\Services\Baas\BaasReconciler;
use Illuminate\Console\Command;

class ReconcileBaas extends Command
{
    protected $signature = 'baas:reconcile
        {--movements : Settle unknown / pending / unposted BaaS movements}
        {--parity : Compare every in-scope account (and the master balance) with BaaS}
        {--age= : Only movements untouched for this many minutes}';

    protected $description = 'Reconcile RexCredit books with rexbank BaaS; exits non-zero when something needs a person';

    public function handle(BaasReconciler $reconciler): int
    {
        $both = ! $this->option('movements') && ! $this->option('parity');
        $problems = 0;

        if ($both || $this->option('movements')) {
            $r = $reconciler->reconcileMovements($this->option('age') !== null ? (int) $this->option('age') : null);
            $this->info("Movements: {$r['checked']} checked, {$r['problems']} need attention.");
            if ($r['items']) {
                $this->table(['reference', 'type', 'was', 'result', 'detail'], array_map(
                    fn ($i) => [$i['reference'], $i['type'], $i['was'], $i['result'], $i['detail'] ?? ''], $r['items']
                ));
            }
            $problems += $r['problems'];
        }

        if ($both || $this->option('parity')) {
            $r = $reconciler->checkParity();
            $this->info("Parity: {$r['checked']} account(s) checked, {$r['problems']} problem(s). Master: {$r['master']['status']}.");
            $bad = array_filter($r['accounts'], fn ($a) => $a['status'] !== 'match');
            if ($bad) {
                $this->table(['account', 'books', 'baas', 'difference', 'status', 'detail'], array_map(
                    fn ($a) => [$a['account'], $a['books'] ?? '', $a['baas'] ?? '', $a['difference'] ?? '', $a['status'], $a['detail'] ?? ''], $bad
                ));
            }
            $problems += $r['problems'];
        }

        return $problems > 0 ? self::FAILURE : self::SUCCESS;
    }
}
