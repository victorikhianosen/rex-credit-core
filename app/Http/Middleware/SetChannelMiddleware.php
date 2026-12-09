<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SetChannelMiddleware
{
    const ALLOWED = ['admin', 'mobile', 'pos', 'whatsapp', 'system', 'web', 'card'];

    public function handle(Request $request, Closure $next, string $channel = 'system'): mixed
    {
        $headerChannel = strtolower((string) $request->header('x-channel', ''));
        if ($headerChannel !== '' && in_array($headerChannel, self::ALLOWED)) {
            $channel = $headerChannel;
        } else {
            $channel = in_array($channel, self::ALLOWED) ? $channel : 'system';
        }

        $request->attributes->set('x_channel', $channel);
        return $next($request);
    }
}
