<?php

namespace App\Traits;

use App\Models\Schedule;

trait CalculatesScheduleDueAmount
{
    protected function calculateScheduleDueAmount(Schedule $schedule): float
    {
        $principal = (float) ($schedule->loan_amount ?? 0);
        $interest  = (float) ($schedule->interest_repayment ?? 0);
        $penalty   = (float) ($schedule->penalty_amount ?? 0);
        $fees      = 0.0;

        foreach ($schedule->getAttributes() as $field => $value) {
            if (preg_match('/^fees_\d+_amount$/', (string) $field) === 1) {
                $fees += (float) ($value ?? 0);
            }
        }

        return round($principal + $interest + $penalty + $fees, 2);
    }
}
