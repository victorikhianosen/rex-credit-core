<?php

namespace App\Services\Bills;

use App\Services\Bills\Providers\ShagoAdapter;
use App\Services\Bills\Providers\TopupboxAdapter;
use App\Services\Bills\Providers\BuyPowerAdapter;
use App\Services\Bills\Providers\QuicktellerAdapter;

class BillsProviderFactory
{
    public static function make(string $provider): BillsProviderInterface
    {
        return match ($provider) {
            'shago'       => new ShagoAdapter(),
            'topupbox'    => new TopupboxAdapter(),
            'buypower'    => new BuyPowerAdapter(),
            'quickteller' => new QuicktellerAdapter(),
            default       => throw new \Exception("Provider [$provider] not supported"),
        };
    }
}
