<?php

namespace App\Jobs;

class ProcessTargetSavingsEODJob extends ProcessFixedDepositEODJob
{
    public function __construct($companyId)
    {
        parent::__construct($companyId, 'target_savings');
    }
}
