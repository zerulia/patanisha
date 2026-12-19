<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckDeviceKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $key = (string) config('patanisha.sms_device_key');

        if ($key === '' || ! hash_equals($key, (string) $request->bearerToken())) {
            return response()->json(['error' => 'Invalid device key.'], 401);
        }

        return $next($request);
    }
}
